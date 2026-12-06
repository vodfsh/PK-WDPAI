<?php

declare(strict_types=1);

namespace App\Models;

final class DailyPractice
{
    public function __construct(
        public readonly \DateTimeImmutable $day,
        public readonly int $sessions,
        public readonly int $practiceSeconds,
        public readonly int $keysPressed,
        public readonly float $topNpm,
        public readonly float $avgAccuracy,
    ) {}
}
