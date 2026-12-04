<?php

namespace App\Infrastructure\Storage;

use App\Application\Port\CoverStorage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Covers on disk (plan D-08). The key is opaque: a UUID with an extension, never the real path.
 * Moving to S3 would be another adapter and one line in the composition (OCP).
 */
final class LocalCoverStorage implements CoverStorage
{
    public function __construct(private readonly Filesystem $disk) {}

    public function put(string $bytes, string $extension): string
    {
        $key = Str::uuid().'.'.$extension;
        $this->disk->put('covers/'.$key, $bytes);

        return $key;
    }

    public function get(string $key): ?string
    {
        $path = 'covers/'.basename($key);

        return $this->disk->exists($path) ? $this->disk->get($path) : null;
    }

    public function delete(string $key): void
    {
        $this->disk->delete('covers/'.basename($key));
    }
}
