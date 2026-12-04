<?php

namespace App\Application;

/** Paginated result of the contract: { items, page, size, total }. */
final class Page
{
    /** @param list<mixed> $items */
    public function __construct(
        public readonly array $items,
        public readonly int $page,
        public readonly int $size,
        public readonly int $total,
    ) {}
}
