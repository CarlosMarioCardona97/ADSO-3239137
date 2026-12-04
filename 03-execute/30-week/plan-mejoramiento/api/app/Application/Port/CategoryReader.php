<?php

namespace App\Application\Port;

/** Reads the five seeded categories (they have no maintenance). */
interface CategoryReader
{
    /** @return list<array{id: string, name: string}> ordered by name. */
    public function all(): array;

    public function nameOf(string $id): ?string;
}
