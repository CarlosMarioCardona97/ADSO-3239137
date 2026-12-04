<?php

namespace App\Application\Port;

/** Password hashing (plan D-09). The domain never sees the plain password. */
interface PasswordHasher
{
    public function hash(string $plain): string;

    public function verify(string $plain, string $hash): bool;
}
