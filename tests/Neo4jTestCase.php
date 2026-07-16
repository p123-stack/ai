<?php

namespace Tests;

use Laravel\Ai\AiServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

/**
 * Lightweight test case for Neo4j unit/feature tests that do not need SQL migrations.
 */
abstract class Neo4jTestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            AiServiceProvider::class,
        ];
    }
}
