<?php

namespace App\Infrastructure\Security;

use App\Application\Port\PasswordHasher;

/** bcrypt hashing adapter (plan D-09). The plain password is never stored or logged. */
final class BcryptPasswordHasher implements PasswordHasher
{
    public function __construct(private readonly int $cost = 12) {}

    public function hash(string $plain): string
    {
        return password_hash($plain, PASSWORD_BCRYPT, ['cost' => $this->cost]);
    }

    public function verify(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }
}
