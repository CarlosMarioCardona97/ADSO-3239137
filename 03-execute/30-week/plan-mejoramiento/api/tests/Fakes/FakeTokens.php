<?php

namespace Tests\Fakes;

use App\Application\Port\TokenIssuer;
use App\Domain\User;

/** Token issuer fake: the token is readable and not signed. */
final class FakeTokens implements TokenIssuer
{
    public function issue(User $user): string
    {
        return "token|{$user->id}|{$user->role->value}";
    }

    public function decode(string $token): ?array
    {
        $parts = explode('|', $token);

        return count($parts) === 3 && $parts[0] === 'token' ? ['sub' => $parts[1], 'role' => $parts[2]] : null;
    }
}
