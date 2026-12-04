<?php

namespace App\Infrastructure\Security;

use App\Application\Port\IdGenerator;
use Illuminate\Support\Str;

/** UUID v4 identifiers as text (api-contract §1). */
final class UuidGenerator implements IdGenerator
{
    public function next(): string
    {
        return (string) Str::uuid();
    }
}
