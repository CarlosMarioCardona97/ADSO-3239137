<?php

namespace App\Application\Port;

/** Generates UUID v4 identifiers as text. */
interface IdGenerator
{
    public function next(): string;
}
