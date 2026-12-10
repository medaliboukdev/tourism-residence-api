<?php

namespace Tests\Concerns;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

trait RefreshMySqlTestDatabase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $database = DB::connection();

        if ($database->getDriverName() !== 'mysql' || $database->getDatabaseName() !== 'tourism_residence_test') {
            throw new RuntimeException('Run database tests against the dedicated MySQL database tourism_residence_test.');
        }
    }
}
