<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\User;

final class UserRepository
{
    public function findByLogin(string $login): ?User
    {
        $statement = Database::connection()->prepare(
            'SELECT id, username, email, password_hash
             FROM users
             WHERE (username = :login OR email = :login) AND deleted_at IS NULL
             LIMIT 1',
        );
        $statement->execute(['login' => $login]);

        $row = $statement->fetch();

        return is_array($row) ? self::fromRow($row) : null;
    }

    public function findById(string $id): ?User
    {
        $statement = Database::connection()->prepare(
            'SELECT id, username, email, password_hash
             FROM users
             WHERE id = :id AND deleted_at IS NULL
             LIMIT 1',
        );
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return is_array($row) ? self::fromRow($row) : null;
    }

    public function usernameExists(string $username): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT 1 FROM users WHERE username = :username LIMIT 1',
        );
        $statement->execute(['username' => $username]);

        return false !== $statement->fetchColumn();
    }

    public function emailExists(string $email): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT 1 FROM users WHERE email = :email LIMIT 1',
        );
        $statement->execute(['email' => $email]);

        return false !== $statement->fetchColumn();
    }

    public function create(string $username, string $email, string $passwordHash): User
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO users (username, email, password_hash)
             VALUES (:username, :email, :password_hash)
             RETURNING id',
        );
        $statement->execute([
            'username' => $username,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        return new User((string) $statement->fetchColumn(), $username, $email, $passwordHash);
    }

    public function touchLastLogin(string $id): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE users SET last_login_at = now() WHERE id = :id',
        );
        $statement->execute(['id' => $id]);
    }

    /**
     * @param array<string,mixed> $row
     */
    private static function fromRow(array $row): User
    {
        return new User(
            (string) $row['id'],
            (string) $row['username'],
            (string) $row['email'],
            null === $row['password_hash'] ? null : (string) $row['password_hash'],
        );
    }
}
