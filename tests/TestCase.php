<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Guard against accidentally running destructive test commands against a non-testing database.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $connection = (string) config('database.default');

        if (in_array($connection, ['mysql', 'mariadb'], true)) {
            $database = (string) config("database.connections.{$connection}.database");

            if (! str_ends_with($database, '_testing')) {
                throw new RuntimeException(
                    "Refusing to run tests against non-testing database [{$database}]. Expected a *_testing database."
                );
            }
        }
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
