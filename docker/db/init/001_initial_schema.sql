BEGIN;

CREATE EXTENSION IF NOT EXISTS citext;

-- ---------------------------------------------------------------------------
-- Enums
-- ---------------------------------------------------------------------------
CREATE TYPE staff_type     AS ENUM ('treble', 'bass', 'grand');
CREATE TYPE input_kind     AS ENUM ('midi', 'qwerty', 'on_screen');

-- ---------------------------------------------------------------------------
-- Users & auth
-- ---------------------------------------------------------------------------
CREATE TABLE users (
  id            uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  username      citext NOT NULL UNIQUE
                CHECK (username ~ '^[A-Za-z0-9_.-]{3,32}$'),
  email         citext NOT NULL UNIQUE,
  password_hash text,                       -- nullable: account may not have a password yet
  created_at    timestamptz NOT NULL DEFAULT now(),   -- "Member since"
  last_login_at timestamptz,
  deleted_at    timestamptz
);

-- Login sessions / "Remember me" tokens (store only a hash of the token)
CREATE TABLE auth_sessions (
  id          uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  user_id     uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  token_hash  text NOT NULL UNIQUE,
  created_at  timestamptz NOT NULL DEFAULT now(),
  expires_at  timestamptz NOT NULL
);
CREATE INDEX ON auth_sessions (user_id);
CREATE INDEX ON auth_sessions (expires_at);

-- ---------------------------------------------------------------------------
-- Practice sessions (one row per finished/aborted test).
-- Powers: Practice History, profile stat cards, chart, calendar, leaderboard.
-- ---------------------------------------------------------------------------
CREATE TABLE practice_sessions (
  id               bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  user_id          uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  played_at        timestamptz NOT NULL DEFAULT now(),

  -- exercise configuration
  staff            staff_type NOT NULL,
  key_signature    text NOT NULL DEFAULT 'C major',     -- e.g. 'C major', 'F# minor'
  bpm              smallint CHECK (bpm BETWEEN 20 AND 400),

  -- test window: 15 / 30 / 60 / 120 seconds, NULL = free run
  test_window      smallint CHECK (test_window IN (15, 30, 60, 120)),
  duration_seconds integer NOT NULL CHECK (duration_seconds >= 0),  -- actual time played

  -- input
  input_kind       input_kind NOT NULL,
  input_device     text,                      -- e.g. 'Roland FP-30X'

  -- results
  keys_pressed     integer NOT NULL DEFAULT 0 CHECK (keys_pressed >= 0),
  correct_keys     integer NOT NULL DEFAULT 0 CHECK (correct_keys >= 0),
  npm              numeric(6,2) NOT NULL CHECK (npm >= 0),       -- net notes/min
  raw_npm          numeric(6,2) CHECK (raw_npm >= 0),            -- gross notes/min
  accuracy         numeric(5,2) NOT NULL CHECK (accuracy BETWEEN 0 AND 100),
  consistency      numeric(5,2) CHECK (consistency BETWEEN 0 AND 100),  -- timing consistency
  score            integer NOT NULL DEFAULT 0 CHECK (score >= 0),

  strict_mode      boolean NOT NULL DEFAULT false,
  completed        boolean NOT NULL DEFAULT true,    -- false = quit (esc) / strict-mode fail
  is_ranked        boolean NOT NULL DEFAULT true,    -- eligible for the leaderboard

  CHECK (correct_keys <= keys_pressed)
);
CREATE INDEX ON practice_sessions (user_id, played_at DESC);
CREATE INDEX ON practice_sessions (staff, test_window, npm DESC) WHERE is_ranked AND completed;

-- ---------------------------------------------------------------------------
-- Views
-- ---------------------------------------------------------------------------

-- Practice History rows, e.g. mode_key = 'Treble C major'
CREATE VIEW practice_history AS
SELECT s.id, s.user_id, s.played_at,
       initcap(s.staff::text) || ' ' || s.key_signature AS mode_key,
       s.duration_seconds, s.test_window, s.npm, s.accuracy, s.score
FROM practice_sessions s
WHERE s.completed;

-- Profile stat cards: top speed, avg accuracy, sessions, keys, practice time
CREATE VIEW user_stats AS
SELECT u.id AS user_id,
       COALESCE(max(s.npm), 0)                  AS top_speed,
       COALESCE(round(avg(s.accuracy), 1), 0)   AS avg_accuracy,
       count(s.id)                              AS sessions_completed,
       COALESCE(sum(s.keys_pressed), 0)         AS keys_pressed,
       COALESCE(sum(s.duration_seconds), 0)     AS practice_seconds
FROM users u
LEFT JOIN practice_sessions s ON s.user_id = u.id AND s.completed
GROUP BY u.id;

-- Per-day rollup: 30-day speed/accuracy chart + practice calendar heatmap
-- (days are UTC; change the time zone here if you want per-user local days)
CREATE VIEW daily_practice AS
SELECT user_id,
       (played_at AT TIME ZONE 'UTC')::date AS day,
       count(*)                  AS sessions,
       sum(duration_seconds)     AS practice_seconds,
       sum(keys_pressed)         AS keys_pressed,
       max(npm)                  AS top_npm,
       round(avg(accuracy), 1)   AS avg_accuracy
FROM practice_sessions
WHERE completed
GROUP BY user_id, (played_at AT TIME ZONE 'UTC')::date;

-- Current streak: consecutive practice days ending today or yesterday
CREATE FUNCTION current_streak(p_user uuid) RETURNS integer
LANGUAGE sql STABLE AS $$
  WITH grp AS (
    SELECT day, day - (row_number() OVER (ORDER BY day))::int AS g
    FROM daily_practice WHERE user_id = p_user
  ), streaks AS (
    SELECT count(*) AS len, max(day) AS last_day FROM grp GROUP BY g
  )
  SELECT COALESCE((SELECT len FROM streaks
                   WHERE last_day >= (now() AT TIME ZONE 'UTC')::date - 1
                   ORDER BY last_day DESC LIMIT 1), 0)::int;
$$;

CREATE FUNCTION longest_streak(p_user uuid) RETURNS integer
LANGUAGE sql STABLE AS $$
  WITH grp AS (
    SELECT day, day - (row_number() OVER (ORDER BY day))::int AS g
    FROM daily_practice WHERE user_id = p_user
  )
  SELECT COALESCE(max(len), 0)::int
  FROM (SELECT count(*) AS len FROM grp GROUP BY g) t;
$$;

-- Leaderboard: each user's best ranked run per staff + test window.
-- Filter with WHERE staff = 'grand' AND test_window = 60 (test_window IS NULL = free run).
CREATE VIEW leaderboard AS
WITH best AS (
  SELECT DISTINCT ON (s.staff, s.test_window, s.user_id)
         s.staff, s.test_window, s.user_id, u.username,
         s.input_kind, s.input_device,
         s.npm, s.raw_npm, s.accuracy, s.consistency, s.played_at AS recorded_at
  FROM practice_sessions s
  JOIN users u ON u.id = s.user_id AND u.deleted_at IS NULL
  WHERE s.is_ranked AND s.completed
  ORDER BY s.staff, s.test_window, s.user_id, s.npm DESC, s.accuracy DESC, s.played_at
)
SELECT b.*,
       rank()  OVER w AS rank,
       count(*) OVER (PARTITION BY staff, test_window) AS total_ranked,
       round(100.0 * rank() OVER w / count(*) OVER (PARTITION BY staff, test_window), 1) AS top_percent
FROM best b
WINDOW w AS (PARTITION BY staff, test_window ORDER BY npm DESC, accuracy DESC);

COMMIT;
