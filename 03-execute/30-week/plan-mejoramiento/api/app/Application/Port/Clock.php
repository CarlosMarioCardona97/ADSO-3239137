<?php

namespace App\Application\Port;

use DateTimeImmutable;

/** Clock (plan D-05). Lets tests check due dates without waiting 5 days. Always returns UTC. */
interface Clock
{
    public function now(): DateTimeImmutable;
}
