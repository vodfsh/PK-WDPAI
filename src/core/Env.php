<?php

declare(strict_types=1);

namespace App\Core;

final class Env
{
    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if (false === $lines) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);

            if ('' === $line || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);

            if ('' === $key || false !== getenv($key)) {
                continue;
            }

            $value = trim($value);

            if (strlen($value) >= 2) {
                $first = $value[0];
                $last = $value[strlen($value) - 1];

                if (('"' === $first && '"' === $last) || ("'" === $first && "'" === $last)) {
                    $value = substr($value, 1, -1);
                }
            }

            putenv($key.'='.$value);
            $_ENV[$key] = $value;
        }
    }
}
