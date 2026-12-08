<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Refuse to run against anything but a *_testing database, so
     * RefreshDatabase can never wipe local or production data (e.g. when
     * config is cached with the real DB name). Runs before the traits,
     * because RefreshDatabase migrates during setUpTraits().
     */
    protected function setUpTraits()
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');

        if (! str_ends_with($database, '_testing')) {
            throw new RuntimeException("Tests must run against a *_testing database, not [{$database}]. Run `php artisan config:clear`.");
        }

        return parent::setUpTraits();
    }
}
