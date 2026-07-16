<?php

namespace Laravel\Ai\Console\Commands;

use Illuminate\Console\Command;
use Laravel\Ai\Neo4j\DocumentStore;
use RuntimeException;
use Throwable;

class Neo4jInstallCommand extends Command
{
    protected $signature = 'neo4j:ai:install';

    protected $description = 'Verify the Neo4j connection and create the vector index (idempotent)';

    public function handle(DocumentStore $store): int
    {
        $this->ensureNeo4jClientInstalled();

        try {
            $this->info('Verifying Neo4j connection...');
            $store->verifyConnection();
            $this->info('Connection OK.');

            $this->info('Ensuring vector index exists...');
            $store->ensureVectorIndex();
            $this->info('Vector index ready: '.config('neo4j.vector_index'));
        } catch (Throwable $e) {
            $this->error('Neo4j install failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Neo4j AI store is ready.');

        return self::SUCCESS;
    }

    protected function ensureNeo4jClientInstalled(): void
    {
        if (! interface_exists(\Laudis\Neo4j\Contracts\ClientInterface::class)) {
            throw new RuntimeException(
                'The laudis/neo4j-php-client package is required. Run: composer require laudis/neo4j-php-client'
            );
        }
    }
}
