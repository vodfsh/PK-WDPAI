<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class AuthSessionRepository
{
    public function create(string $userId, string $tokenHash, \DateTimeImmutable $expiresAt): void
    {
        $connection = Database::connection();

        // Opportunistic cleanup so expired tokens do not accumulate.
        $connection->exec('DELETE FROM auth_sessions WHERE expires_at <= now()');

        $statement = $connection->prepare(
            'INSERT INTO auth_sessions (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, :expires_at)',
        );
        $statement->execute([
            'user_id' => $userId,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt->format('Y-m-d H:i:sP'),
        ]);
    }

    public function findUserIdByTokenHash(string $tokenHash): ?string
    {
        $statement = Database::connection()->prepare(
            'SELECT s.user_id
             FROM auth_sessions s
             JOIN users u ON u.id = s.user_id AND u.deleted_at IS NULL
             WHERE s.token_hash = :token_hash AND s.expires_at > now()
             LIMIT 1',
        );
        $statement->execute(['token_hash' => $tokenHash]);

        $userId = $statement->fetchColumn();

        return is_string($userId) ? $userId : null;
    }

    public function deleteByTokenHash(string $tokenHash): void
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM auth_sessions WHERE token_hash = :token_hash',
        );
        $statement->execute(['token_hash' => $tokenHash]);
    }
}
