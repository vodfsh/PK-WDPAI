<?php

declare(strict_types=1);

namespace App\Core;

final class Database
{
    private static ?\PDO $connection = null;

    public static function connection(): \PDO
    {
        if (self::$connection instanceof \PDO) {
            return self::$connection;
        }

        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            self::env('DB_HOST'),
            self::env('DB_PORT'),
            self::env('POSTGRES_DB'),
        );

        self::$connection = new \PDO(
            $dsn,
            self::env('POSTGRES_USER'),
            self::env('POSTGRES_PASSWORD'),
            [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES => false,
            ],
        );

        return self::$connection;
    }

    private static function env(string $key): string
    {
        $value = getenv($key);

        if (false === $value || '' === $value) {
            throw new \RuntimeException('Missing environment variable: '.$key);
        }

        return $value;
    }
}
