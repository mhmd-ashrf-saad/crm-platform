<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // Registered here, before setUpTheTestEnvironment fires the callbacks:
        // in setUp() the application this singleton belongs to does not exist yet.
        ParallelTesting::setUpTestDatabase(function (string $database, string $token) {
            if (! Schema::hasTable('lead_pipelines')) {
                throw new RuntimeException(
                    "Parallel test database '{$database}' (token {$token}) was created without a migrated schema; ".
                    'run `make test-db` to purge stale parallel worker databases.'
                );
            }

            $exitCode = Artisan::call('sijilna:data-patches');

            if ($exitCode !== 0) {
                throw new RuntimeException(
                    "Running data patches on parallel test database '{$database}' (token {$token}) failed with exit code {$exitCode}; ".
                    'run `make test-db`.'
                );
            }

            $exitCode = Artisan::call('db:seed', ['--force' => true]);

            if ($exitCode !== 0) {
                throw new RuntimeException(
                    "Seeding parallel test database '{$database}' (token {$token}) failed with exit code {$exitCode}; ".
                    'run `make test-db`.'
                );
            }
        });

        return $app;
    }
}
