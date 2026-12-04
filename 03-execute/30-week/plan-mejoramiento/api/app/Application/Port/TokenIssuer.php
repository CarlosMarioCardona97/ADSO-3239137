<?php

namespace App\Application\Port;

use App\Domain\User;

/** Issues and verifies the session token (8-hour JWT, plan D-11). */
interface TokenIssuer
{
    public const TTL_SECONDS = 28800;

    public function issue(User $user): string;

    /** @return array{sub: string, role: string}|null null when the token is invalid or expired. */
    public function decode(string $token): ?array;
}
