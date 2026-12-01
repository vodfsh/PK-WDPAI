<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    public function __construct(
        public readonly int $id,
        public readonly string $username,
        public readonly string $email,
        public readonly string $passwordHash,
    ) {}

    public static function findByLogin(string $login): ?self
    {
        $statement = Database::connection()->prepare(
            'SELECT id, username, email, password_hash FROM users WHERE username = :username OR email = :email LIMIT 1',
        );
        $statement->execute(['username' => $login, 'email' => $login]);

        $row = $statement->fetch();

        return is_array($row) ? self::fromRow($row) : null;
    }

    public static function findById(int $id): ?self
    {
        $statement = Database::connection()->prepare(
            'SELECT id, username, email, password_hash FROM users WHERE id = :id LIMIT 1',
        );
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        return is_array($row) ? self::fromRow($row) : null;
    }

    public static function usernameExists(string $username): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT 1 FROM users WHERE username = :username LIMIT 1',
        );
        $statement->execute(['username' => $username]);

        return false !== $statement->fetchColumn();
    }

    public static function emailExists(string $email): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT 1 FROM users WHERE email = :email LIMIT 1',
        );
        $statement->execute(['email' => $email]);

        return false !== $statement->fetchColumn();
    }

    public static function create(string $username, string $email, string $passwordHash): self
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO users (username, email, password_hash) VALUES (:username, :email, :password_hash) RETURNING id',
        );
        $statement->execute([
            'username' => $username,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        return new self((int) $statement->fetchColumn(), $username, $email, $passwordHash);
    }

    /**
     * @param array<string,mixed> $row
     */
    private static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['username'],
            (string) $row['email'],
            (string) $row['password_hash'],
        );
    }
}
