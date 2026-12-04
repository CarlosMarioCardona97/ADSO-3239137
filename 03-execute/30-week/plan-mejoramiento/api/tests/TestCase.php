<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Safety: feature tests drop and recreate the schema (RefreshDatabase).
     * If the connection does not point to a database ending in "_test", they stop before touching anything.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Las pruebas solo corren contra una base *_test; se recibió «{$database}».");
        }
    }
}
