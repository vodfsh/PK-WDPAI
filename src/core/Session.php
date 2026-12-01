<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (PHP_SESSION_ACTIVE !== session_status()) {
            session_start();
        }
    }

    public static function login(int $userId): void
    {
        self::start();

        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
    }

    public static function userId(): ?int
    {
        self::start();

        $userId = $_SESSION['user_id'] ?? null;

        return is_int($userId) ? $userId : null;
    }
}
