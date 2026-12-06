<?php

declare(strict_types=1);

namespace App\Models;

final class User
{
    public function __construct(
        public readonly string $id,
        public readonly string $username,
        public readonly string $email,
        public readonly ?string $passwordHash,
        public readonly \DateTimeImmutable $createdAt,
    ) {}
}
