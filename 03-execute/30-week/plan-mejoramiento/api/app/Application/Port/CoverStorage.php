<?php

namespace App\Application\Port;

/** Cover image storage (plan D-08). The database only keeps the opaque key. */
interface CoverStorage
{
    /** Stores the binary and returns a new opaque key. */
    public function put(string $bytes, string $extension): string;

    public function get(string $key): ?string;

    public function delete(string $key): void;
}
