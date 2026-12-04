<?php

namespace App\Infrastructure\Persistence;

use DateTimeImmutable;
use DateTimeZone;

/** Conversion between PostgreSQL `timestamptz` and DateTimeImmutable in UTC (RN-6). */
final class Timestamps
{
    public static function toDb(DateTimeImmutable $instant): string
    {
        return $instant->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.uP');
    }

    public static function fromDb(?string $value): ?DateTimeImmutable
    {
        return $value === null ? null : (new DateTimeImmutable($value))->setTimezone(new DateTimeZone('UTC'));
    }

    /** Date and time ending in Z for the HTTP contract (api-contract §1). */
    public static function toApi(?DateTimeImmutable $instant): ?string
    {
        return $instant?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }
}
