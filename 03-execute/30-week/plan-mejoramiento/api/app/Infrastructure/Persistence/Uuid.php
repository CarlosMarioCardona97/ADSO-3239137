<?php

namespace App\Infrastructure\Persistence;

/** PostgreSQL fails on text that is not a UUID in a uuid column; it is filtered before querying. */
final class Uuid
{
    public static function isValid(string $value): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) === 1;
    }
}
