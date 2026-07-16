<?php

namespace Laravel\Ai\Neo4j;

use Illuminate\Support\ServiceProvider;
use Laudis\Neo4j\Authentication\Authenticate;
use Laudis\Neo4j\ClientBuilder;
use Laudis\Neo4j\Contracts\ClientInterface;
use Laravel\Ai\Neo4j\Contracts\DocumentRetriever;
use RuntimeException;

class Neo4jServiceProvider extends ServiceProvider
{
    /**
     * Register Neo4j document store services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/neo4j.php', 'neo4j');

        $this->app->singleton(ClientInterface::class, function () {
            if (! class_exists(ClientBuilder::class)) {
                throw new RuntimeException(
                    'The laudis/neo4j-php-client package is required. Run: composer require laudis/neo4j-php-client'
                );
            }

            $uri = (string) config('neo4j.uri');
            $database = config('neo4j.database');

            $url = $database
                ? (str_contains($uri, '?') ? "{$uri}&database={$database}" : "{$uri}?database={$database}")
                : $uri;

            return ClientBuilder::create()
                ->withDriver(
                    'default',
                    $url,
                    Authenticate::basic(
                        (string) config('neo4j.username'),
                        (string) config('neo4j.password'),
                    ),
                )
                ->withDefaultDriver('default')
                ->build();
        });

        $this->app->singleton(DocumentStore::class);
        $this->app->bind(DocumentRetriever::class, Neo4jDocumentRetriever::class);
    }

    /**
     * Bootstrap Neo4j publishing.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/neo4j.php' => config_path('neo4j.php'),
            ], ['neo4j-ai-config', 'ai-neo4j-config']);
        }
    }
}
