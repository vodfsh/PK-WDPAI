<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\DailyPractice;
use App\Models\PracticeHistoryEntry;
use App\Models\UserStats;

final class PracticeRepository
{
    public function statsForUser(string $userId): UserStats
    {
        $statement = Database::connection()->prepare(
            'SELECT top_speed, avg_accuracy, sessions_completed, keys_pressed, practice_seconds
             FROM user_stats
             WHERE user_id = :user_id
             LIMIT 1',
        );
        $statement->execute(['user_id' => $userId]);

        $row = $statement->fetch();

        if (!is_array($row)) {
            return new UserStats(0.0, 0.0, 0, 0, 0);
        }

        return new UserStats(
            (float) $row['top_speed'],
            (float) $row['avg_accuracy'],
            (int) $row['sessions_completed'],
            (int) $row['keys_pressed'],
            (int) $row['practice_seconds'],
        );
    }

    public function countHistoryForUser(string $userId): int
    {
        $statement = Database::connection()->prepare(
            'SELECT count(*) FROM practice_history WHERE user_id = :user_id',
        );
        $statement->execute(['user_id' => $userId]);

        return (int) $statement->fetchColumn();
    }

    /**
     * @return list<PracticeHistoryEntry>
     */
    public function historyForUser(string $userId, int $limit, int $offset): array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, played_at, mode_key, duration_seconds, test_window, npm, accuracy, score
             FROM practice_history
             WHERE user_id = :user_id
             ORDER BY played_at DESC
             LIMIT :limit OFFSET :offset',
        );
        $statement->bindValue(':user_id', $userId);
        $statement->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $statement->execute();

        $entries = [];

        foreach ($statement->fetchAll() as $row) {
            if (!is_array($row)) {
                continue;
            }

            $entries[] = new PracticeHistoryEntry(
                (int) $row['id'],
                new \DateTimeImmutable((string) $row['played_at']),
                (string) $row['mode_key'],
                (int) $row['duration_seconds'],
                null === $row['test_window'] ? null : (int) $row['test_window'],
                (float) $row['npm'],
                (float) $row['accuracy'],
                (int) $row['score'],
            );
        }

        return $entries;
    }

    /**
     * @return list<DailyPractice>
     */
    public function dailyForUser(string $userId, int $days): array
    {
        $since = (new \DateTimeImmutable('today'))->modify('-'.$days.' days')->format('Y-m-d');

        $statement = Database::connection()->prepare(
            'SELECT day, sessions, practice_seconds, keys_pressed, top_npm, avg_accuracy
             FROM daily_practice
             WHERE user_id = :user_id AND day >= :since
             ORDER BY day ASC',
        );
        $statement->execute(['user_id' => $userId, 'since' => $since]);

        $entries = [];

        foreach ($statement->fetchAll() as $row) {
            if (!is_array($row)) {
                continue;
            }

            $entries[] = new DailyPractice(
                new \DateTimeImmutable((string) $row['day']),
                (int) $row['sessions'],
                (int) $row['practice_seconds'],
                (int) $row['keys_pressed'],
                (float) $row['top_npm'],
                (float) $row['avg_accuracy'],
            );
        }

        return $entries;
    }
}
