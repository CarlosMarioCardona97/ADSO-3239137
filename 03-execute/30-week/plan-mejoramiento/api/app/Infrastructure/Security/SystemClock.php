<?php

namespace App\Infrastructure\Security;

use App\Application\Port\Clock;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Real clock in UTC. `CLOCK_OFFSET_DAYS` (default 0) is only used by the seeding instance to create
 * demo overdue loans through the API (plan D-15). The domain does not notice.
 */
final class SystemClock implements Clock
{
    public function __construct(private readonly int $offsetDays = 0) {}

    public function now(): DateTimeImmutable
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

        return $this->offsetDays === 0 ? $now : $now->modify("{$this->offsetDays} days");
    }
}
