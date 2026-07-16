<?php

namespace Laravel\Ai\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Neo4j\DocumentStore;
use RuntimeException;
use Throwable;

class Neo4jImportCommand extends Command
{
    protected $signature = 'neo4j:ai:import
                            {--path= : Path to a JSON file of documents [{id,title,content}, ...]}
                            {--fresh : Delete existing documents before importing}';

    protected $description = 'Import documents into Neo4j with embeddings generated via Laravel AI';

    public function handle(DocumentStore $store): int
    {
        $this->ensureNeo4jClientInstalled();

        $path = $this->option('path');

        if (! is_string($path) || $path === '') {
            $this->error('Please provide --path to a JSON documents file.');

            return self::FAILURE;
        }

        if (! File::exists($path)) {
            $this->error("Document file not found: {$path}");

            return self::FAILURE;
        }

        try {
            /** @var list<array{id: string, title: string, content: string}> $documents */
            $documents = json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            $this->error('Failed to parse documents JSON: '.$e->getMessage());

            return self::FAILURE;
        }

        if ($documents === []) {
            $this->warn('No documents found in the file.');

            return self::SUCCESS;
        }

        try {
            $this->info('Verifying Neo4j connection...');
            $store->verifyConnection();

            if ($this->option('fresh')) {
                $this->warn('Clearing existing Document nodes...');
                $store->clear();
            }

            $this->info('Ensuring vector index exists...');
            $store->ensureVectorIndex();

            $contents = array_map(
                fn (array $document) => "{$document['title']}\n\n{$document['content']}",
                $documents,
            );

            $dimensions = (int) config('neo4j.embedding_dimensions', 1536);

            $this->info('Generating embeddings for '.count($documents).' documents...');
            $response = Embeddings::for($contents)
                ->dimensions($dimensions)
                ->generate();

            $bar = $this->output->createProgressBar(count($documents));
            $bar->start();

            foreach ($documents as $index => $document) {
                $store->upsert([
                    'id' => $document['id'],
                    'title' => $document['title'],
                    'content' => $document['content'],
                    'embedding' => $response->embeddings[$index],
                ]);

                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);

            $this->info('Successfully imported '.$store->count().' documents into Neo4j.');
        } catch (Throwable $e) {
            $this->error('Import failed: '.$e->getMessage());

            return self::FAILURE;
        }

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
