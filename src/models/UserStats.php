<?php

declare(strict_types=1);

namespace App\Models;

final class UserStats
{
    public function __construct(
        public readonly float $topSpeed,
        public readonly float $avgAccuracy,
        public readonly int $sessionsCompleted,
        public readonly int $keysPressed,
        public readonly int $practiceSeconds,
    ) {}

    public function practiceHours(): int
    {
        return intdiv($this->practiceSeconds, 3600);
    }

    public function practiceMinutes(): int
    {
        return intdiv($this->practiceSeconds % 3600, 60);
    }
}
