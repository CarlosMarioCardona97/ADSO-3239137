<?php

namespace App\Infrastructure\Security;

use App\Application\Port\Clock;
use App\Application\Port\TokenIssuer;
use App\Domain\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Throwable;

/** HS256 JWT adapter valid for 8 hours (plan D-11). Carries only `sub` and `role`: no personal data. */
final class JwtTokenIssuer implements TokenIssuer
{
    public function __construct(
        private readonly string $secret,
        private readonly Clock $clock,
    ) {}

    public function issue(User $user): string
    {
        $this->assertSecret();
        $now = $this->clock->now()->getTimestamp();

        return JWT::encode([
            'sub' => $user->id,
            'role' => $user->role->value,
            'iat' => $now,
            'exp' => $now + self::TTL_SECONDS,
        ], $this->secret, 'HS256');
    }

    public function decode(string $token): ?array
    {
        $this->assertSecret();
        try {
            JWT::$timestamp = $this->clock->now()->getTimestamp();
            $claims = (array) JWT::decode($token, new Key($this->secret, 'HS256'));
        } catch (Throwable) {
            return null;   // invalid signature, expired or malformed token → 401
        }

        if (! is_string($claims['sub'] ?? null) || ! is_string($claims['role'] ?? null)) {
            return null;
        }

        return ['sub' => $claims['sub'], 'role' => $claims['role']];
    }

    /** The secret comes from the environment (article IX) and must be long for HS256 to be safe. */
    private function assertSecret(): void
    {
        if (strlen($this->secret) < 32) {
            throw new \RuntimeException('JWT_SECRET debe tener al menos 32 caracteres.');
        }
    }
}
