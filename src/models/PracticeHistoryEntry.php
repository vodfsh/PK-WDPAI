<?php

declare(strict_types=1);

namespace App\Models;

final class PracticeHistoryEntry
{
    public function __construct(
        public readonly int $id,
        public readonly \DateTimeImmutable $playedAt,
        public readonly string $modeKey,
        public readonly int $durationSeconds,
        public readonly ?int $testWindow,
        public readonly float $npm,
        public readonly float $accuracy,
        public readonly int $score,
    ) {}

    public function durationLabel(): string
    {
        $minutes = intdiv($this->durationSeconds, 60);
        $remaining = $this->durationSeconds % 60;

        return 0 === $minutes ? $remaining.'s' : $minutes.'m '.$remaining.'s';
    }
}
