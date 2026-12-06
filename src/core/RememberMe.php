<?php

declare(strict_types=1);

namespace App\Core;

use App\Repositories\AuthSessionRepository;

/**
 * Persistent "remember me" tokens.
 *
 * Only a SHA-256 hash of the token is stored in the database; the raw token
 * lives in an HttpOnly cookie on the client.
 */
final class RememberMe
{
    private const COOKIE_NAME = 'remember_token';
    private const LIFETIME = 60 * 60 * 24 * 30; // 30 days

    public function __construct(
        private readonly AuthSessionRepository $sessions = new AuthSessionRepository(),
    ) {}

    /**
     * Issues a fresh token. Call clear() first to revoke an existing one.
     */
    public function issue(string $userId): void
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = new \DateTimeImmutable('+'.self::LIFETIME.' seconds');

        $this->sessions->create($userId, self::hash($token), $expiresAt);
        $this->writeCookie($token, $expiresAt->getTimestamp());
    }

    /**
     * Restores the PHP session from a valid remember-me cookie, if any.
     */
    public function restore(): void
    {
        if (null !== Session::userId()) {
            return;
        }

        $token = $this->cookieToken();

        if (null === $token) {
            return;
        }

        $userId = $this->sessions->findUserIdByTokenHash(self::hash($token));

        if (null === $userId) {
            $this->forgetCookie();

            return;
        }

        // Rotate the token on every successful restore (single use).
        $this->sessions->deleteByTokenHash(self::hash($token));
        $this->issue($userId);

        Session::login($userId);
    }

    /**
     * Revokes the current browser token and clears the cookie.
     */
    public function clear(): void
    {
        $token = $this->cookieToken();

        if (null !== $token) {
            $this->sessions->deleteByTokenHash(self::hash($token));
        }

        $this->forgetCookie();
    }

    private function cookieToken(): ?string
    {
        $token = $_COOKIE[self::COOKIE_NAME] ?? null;

        return is_string($token) && '' !== $token ? $token : null;
    }

    private function writeCookie(string $value, int $expires): void
    {
        $options = [
            'expires' => $expires,
            'path' => '/',
            'secure' => $this->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ];

        setcookie(self::COOKIE_NAME, $value, $options);
        $_COOKIE[self::COOKIE_NAME] = $value;
    }

    private function forgetCookie(): void
    {
        $this->writeCookie('', time() - 3600);
        unset($_COOKIE[self::COOKIE_NAME]);
    }

    private function isSecure(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';

        return '' !== $https && 'off' !== $https;
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
