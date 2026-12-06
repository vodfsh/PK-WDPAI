-- Play it by Eye: seed data (run AFTER schema.sql)
--
-- Login:  username 'demo' / email 'demo' / password 'demo'   (bcrypt via pgcrypto)

BEGIN;

CREATE EXTENSION IF NOT EXISTS pgcrypto;
SELECT setseed(0.42);   -- repeatable "random" data

-- midnight UTC today (daily_practice buckets days in UTC)
CREATE TEMP TABLE _t ON COMMIT DROP AS
SELECT (date_trunc('day', now() AT TIME ZONE 'UTC') AT TIME ZONE 'UTC') AS today0;

-- ---------------------------------------------------------------------------
-- Users
-- ---------------------------------------------------------------------------
INSERT INTO users (username, email, password_hash, created_at, last_login_at) VALUES
  ('demo', 'demo', crypt('demo', gen_salt('bf', 10)), '2023-10-14 09:00+00', now());

INSERT INTO users (username, email, created_at) VALUES
  ('allegro_maestro',  'allegro_maestro@example.com',  '2024-01-10 10:00+00'),
  ('chopin_nocturne',  'chopin_nocturne@example.com',  '2024-02-02 10:00+00'),
  ('bach_inventions',  'bach_inventions@example.com',  '2024-03-21 10:00+00'),
  ('octave_runner',    'octave_runner@example.com',    '2024-05-05 10:00+00'),
  ('sightread_sam',    'sightread_sam@example.com',    '2024-06-18 10:00+00');

INSERT INTO users (username, email, created_at)
SELECT 'player_' || lpad(i::text, 4, '0'),
       'player_' || lpad(i::text, 4, '0') || '@example.com',
       now() - make_interval(days => 30 + floor(random() * 900)::int)
FROM generate_series(1, 1423) AS i;

-- ---------------------------------------------------------------------------
-- User 'a': explicit recent history (matches the profile page)
-- ---------------------------------------------------------------------------
INSERT INTO practice_sessions
  (user_id, played_at, staff, key_signature, bpm, test_window, duration_seconds,
   input_kind, input_device, keys_pressed, correct_keys, npm, raw_npm, accuracy, consistency, score)
SELECT u.id, v.played_at, v.staff::staff_type, v.key_signature, 120, v.win, v.win,
       'midi', 'Roland FP-30X', v.keys, v.correct, v.npm, v.raw, v.acc, v.cons, v.score
FROM users u
CROSS JOIN _t
CROSS JOIN LATERAL (VALUES
  -- played_at,                                          staff,    key,       win, keys, correct, npm,    raw,    acc,    cons,  score
  (now() - interval '2 hours',                           'treble', 'C major',  60, 164, 164, 164.00, 164.00, 100.00, 96.50,  9840),
  (now() - interval '5 hours 13 minutes',                'grand',  'C major', 120, 303, 296, 148.00, 151.50,  97.80, 91.20, 17450),
  (_t.today0 - interval '1 day'  + interval '20 hours 4 minutes',  'bass',   'C major',  30,  77,  76, 152.00, 154.00,  98.50, 93.10,  4480),
  (_t.today0 - interval '1 day'  + interval '18 hours 42 minutes', 'treble', 'F major',  60, 144, 139, 139.00, 144.00,  96.20, 89.80,  8120),
  (_t.today0 - interval '3 days' + interval '7 hours 30 minutes',  'treble', 'C major',  60, 160, 159, 159.00, 160.00,  99.10, 94.60,  9410),
  -- the run behind "Your Current Standing" (Grand Staff / 60s, rank #142)
  (_t.today0 - interval '20 days' + interval '18 hours',           'grand',  'C major',  60, 122, 119, 118.50, 122.00,  97.40, 90.40,  6925)
) AS v(played_at, staff, key_signature, win, keys, correct, npm, raw, acc, cons, score)
WHERE u.username = 'demo';

-- ---------------------------------------------------------------------------
-- User 'a': a year of generated practice (1-6 runs per active day,
-- always active for the last 18 days, off on day 19 => current streak = 18)
-- ---------------------------------------------------------------------------
WITH days AS MATERIALIZED (
  SELECT d AS ago
  FROM generate_series(0, 364) AS d
  WHERE d < 18 OR (d <> 18 AND random() < 0.85)
), draw AS MATERIALIZED (
  SELECT days.ago,
         random() AS r_time, random() AS r_staff, random() AS r_win, random() AS r_dur,
         random() AS r_key,  random() AS r_bpm,   random() AS r_npm, random() AS r_acc,
         random() AS r_cons, random() AS r_in
  FROM days
  CROSS JOIN LATERAL generate_series(1, 1 + floor(random() * 6)::int) AS g(n)
), a AS MATERIALIZED (
  SELECT ago, r_time, r_key, r_bpm, r_npm, r_acc, r_cons, r_in,
         CASE WHEN r_staff < 0.45 THEN 'treble'
              WHEN r_staff < 0.75 THEN 'bass'
              ELSE 'grand' END::staff_type AS staff,
         r_dur,
         CASE WHEN r_win < 0.15 THEN 15 WHEN r_win < 0.35 THEN 30
              WHEN r_win < 0.75 THEN 60 WHEN r_win < 0.92 THEN 120 END AS win0,
         r_staff
  FROM draw
), b AS MATERIALIZED (
  SELECT a.*,
         -- keep Grand/60s free of generated runs so the explicit 118.50 run stays that board's best
         CASE WHEN staff = 'grand' AND win0 = 60 THEN 120 ELSE win0 END AS test_window
  FROM a
), c AS MATERIALIZED (
  SELECT b.*,
         COALESCE(test_window, 20 + floor(r_dur * 160)::int) AS dur,
         round(least(160, (CASE WHEN ago < 30 THEN 94 + (29 - ago) * 66 / 29.0
                                ELSE 60 + (365 - ago) * 34 / 335.0 END)
                          * (0.94 + r_npm * 0.08))::numeric, 2) AS npm,
         round((97.2 + r_acc * 2.8)::numeric, 2) AS acc,
         round((84 + r_cons * 12)::numeric, 2)   AS cons
  FROM b
), d AS MATERIALIZED (
  SELECT c.*,
         round(npm * dur / 60.0)::int AS correct
  FROM c
), e AS MATERIALIZED (
  SELECT d.*,
         greatest(correct, round(correct * 100 / acc))::int AS keys
  FROM d
)
INSERT INTO practice_sessions
  (user_id, played_at, staff, key_signature, bpm, test_window, duration_seconds,
   input_kind, input_device, keys_pressed, correct_keys, npm, raw_npm, accuracy, consistency, score)
SELECT (SELECT id FROM users WHERE username = 'demo'),
       CASE WHEN e.ago = 0   -- today: spread runs between midnight UTC and now
            THEN _t.today0 + e.r_time * (now() - interval '1 minute' - _t.today0)
            ELSE _t.today0 - make_interval(days => e.ago) + interval '7 hours' + e.r_time * interval '15 hours'
       END,
       e.staff,
       (ARRAY['C major','G major','D major','F major','Bb major','A minor','E minor','D minor'])[1 + floor(e.r_key * 8)::int],
       (ARRAY[80, 100, 120, 140])[1 + floor(e.r_bpm * 4)::int],
       e.test_window,
       e.dur,
       CASE WHEN e.r_in < 0.93 THEN 'midi' ELSE 'qwerty' END::input_kind,
       CASE WHEN e.r_in < 0.93 THEN 'Roland FP-30X' ELSE 'QWERTY Keybed' END,
       e.keys,
       e.correct,
       e.npm,
       round(e.keys * 60.0 / e.dur, 2),
       e.acc,
       e.cons,
       round(e.npm * e.dur * e.acc / 100)::int
FROM e CROSS JOIN _t;

-- ---------------------------------------------------------------------------
-- Leaderboard: Grand Staff / 60s  (top 5 as in the mock)
-- ---------------------------------------------------------------------------
INSERT INTO practice_sessions
  (user_id, played_at, staff, key_signature, bpm, test_window, duration_seconds,
   input_kind, input_device, keys_pressed, correct_keys, npm, raw_npm, accuracy, consistency, score)
SELECT u.id, v.played_at::timestamptz, 'grand', 'C major', 120, 60, 60,
       v.kind::input_kind, v.device,
       round(v.raw)::int, round(v.npm)::int, v.npm, v.raw, v.acc, v.cons,
       round(v.npm * 60 * v.acc / 100)::int
FROM (VALUES
  ('allegro_maestro', '2025-03-14 18:30+00', 'midi',   'Yamaha CLP-745', 172.40, 181.20, 99.40, 94.20),
  ('chopin_nocturne', '2025-03-12 18:30+00', 'midi',   'Kawai MP11SE',   168.10, 174.50, 98.90, 92.80),
  ('bach_inventions', '2025-03-10 18:30+00', 'midi',   'Roland RD-2000', 164.70, 169.80, 99.10, 91.60),
  ('octave_runner',   '2025-03-08 18:30+00', 'midi',   'Nord Piano 5',   159.20, 166.00, 97.80, 89.40),
  ('sightread_sam',   '2025-03-05 18:30+00', 'qwerty', 'QWERTY Keybed',  155.00, 161.40, 98.20, 88.70)
) AS v(username, played_at, kind, device, npm, raw, acc, cons)
JOIN users u ON u.username = v.username;

-- Fillers: 136 users faster than 'a' (119.00-154.00) and 1287 slower (20.00-118.00)
-- => 5 named + 136 = 141 ahead of 'a'  =>  'a' is #142 of 1429 (top 9.9%)
WITH f AS (
  SELECT id, row_number() OVER (ORDER BY username) AS i
  FROM users
  WHERE username LIKE 'player\_%'
), g AS MATERIALIZED (
  SELECT id, i,
         round((CASE WHEN i <= 136 THEN 119 + (i - 1) * 35 / 135.0
                     ELSE 20 + (i - 137) * 98 / 1286.0 END)::numeric, 2) AS npm,
         random() AS r1, random() AS r2, random() AS r3, random() AS r4, random() AS r5
  FROM f
), h AS MATERIALIZED (
  SELECT g.*,
         round((1.03 + r4 * 0.06)::numeric * npm, 2) AS raw,
         round((93 + r4 * 6.8)::numeric, 2)          AS acc,
         round((78 + r5 * 17)::numeric, 2)           AS cons
  FROM g
)
INSERT INTO practice_sessions
  (user_id, played_at, staff, key_signature, bpm, test_window, duration_seconds,
   input_kind, input_device, keys_pressed, correct_keys, npm, raw_npm, accuracy, consistency, score)
SELECT id,
       now() - make_interval(days => 1 + floor(r1 * 600)::int),
       'grand', 'C major', 120, 60, 60,
       CASE WHEN r2 < 0.9 THEN 'midi' ELSE 'qwerty' END::input_kind,
       CASE WHEN r2 < 0.9
            THEN (ARRAY['Yamaha P-125','Roland FP-10','Casio CDP-S160','Kawai ES120','Korg B2'])[1 + floor(r3 * 5)::int]
            ELSE 'QWERTY Keybed' END,
       round(raw)::int, round(npm)::int, npm, raw, acc, cons,
       round(npm * 60 * acc / 100)::int
FROM h;

-- ---------------------------------------------------------------------------
-- Leaderboard: every other staff / test-window combination
-- (5 named users + player_0001..0100, one best run each)
-- ---------------------------------------------------------------------------
WITH u AS (
  SELECT id, username FROM users
  WHERE username IN ('allegro_maestro','chopin_nocturne','bach_inventions','octave_runner','sightread_sam')
     OR username BETWEEN 'player_0001' AND 'player_0100'
), combos AS (
  SELECT s.staff, w.win
  FROM unnest(enum_range(NULL::staff_type)) AS s(staff)
  CROSS JOIN (VALUES (15), (30), (60), (120), (NULL::int)) AS w(win)
  WHERE NOT (s.staff = 'grand' AND w.win IS NOT DISTINCT FROM 60)
), draw AS MATERIALIZED (
  SELECT u.id, u.username, combos.staff, combos.win,
         random() AS r1, random() AS r2, random() AS r3, random() AS r4, random() AS r5
  FROM u CROSS JOIN combos
), calc AS MATERIALIZED (
  SELECT draw.*,
         COALESCE(win, 20 + floor(r1 * 160)::int) AS dur,
         round((CASE WHEN username IN ('allegro_maestro','chopin_nocturne','bach_inventions','octave_runner','sightread_sam')
                     THEN 120 + r2 * 50 ELSE 40 + r2 * 125 END)::numeric, 2) AS npm,
         round((94 + r3 * 5.9)::numeric, 2)  AS acc,
         round((80 + r4 * 15)::numeric, 2)   AS cons
  FROM draw
), calc2 AS MATERIALIZED (
  SELECT calc.*, round((npm * (1.03 + r5 * 0.06))::numeric, 2) AS raw
  FROM calc
)
INSERT INTO practice_sessions
  (user_id, played_at, staff, key_signature, bpm, test_window, duration_seconds,
   input_kind, input_device, keys_pressed, correct_keys, npm, raw_npm, accuracy, consistency, score)
SELECT id,
       now() - make_interval(days => 1 + floor(r1 * 300)::int),
       staff, 'C major', 120, win, dur,
       CASE WHEN username = 'sightread_sam' THEN 'qwerty' ELSE 'midi' END::input_kind,
       CASE username WHEN 'allegro_maestro' THEN 'Yamaha CLP-745'
                     WHEN 'chopin_nocturne' THEN 'Kawai MP11SE'
                     WHEN 'bach_inventions' THEN 'Roland RD-2000'
                     WHEN 'octave_runner'   THEN 'Nord Piano 5'
                     WHEN 'sightread_sam'   THEN 'QWERTY Keybed'
                     ELSE 'Yamaha P-125' END,
       greatest(round(npm * dur / 60.0), round(raw * dur / 60.0))::int,
       round(npm * dur / 60.0)::int,
       npm, raw, acc, cons,
       round(npm * dur * acc / 100)::int
FROM calc2;

COMMIT;

ANALYZE;
