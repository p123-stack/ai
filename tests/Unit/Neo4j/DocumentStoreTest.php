<?php

uses(Tests\Neo4jTestCase::class);

use Laravel\Ai\Neo4j\DocumentStore;
use Laudis\Neo4j\Contracts\ClientInterface;
use Laudis\Neo4j\Databags\SummarizedResult;
use Mockery as m;

it('builds an idempotent vector index query', function () {
    config([
        'neo4j.vector_index' => 'document_embeddings',
        'neo4j.embedding_dimensions' => 1536,
        'neo4j.documents.label' => 'Document',
        'neo4j.documents.properties.embedding' => 'embedding',
    ]);

    $summary = null;
    $empty = new SummarizedResult($summary, [], []);

    $client = m::mock(ClientInterface::class);
    $client->shouldReceive('run')
        ->once()
        ->withArgs(function (string $cypher) {
            return str_contains($cypher, 'CREATE VECTOR INDEX `document_embeddings` IF NOT EXISTS')
                && str_contains($cypher, 'FOR (d:Document) ON (d.embedding)')
                && str_contains($cypher, '`vector.dimensions`: 1536');
        })
        ->andReturn($empty);

    $store = new DocumentStore($client);
    $store->ensureVectorIndex();
});

it('upserts a document with the configured label and properties', function () {
    config([
        'neo4j.documents.label' => 'Document',
        'neo4j.documents.properties' => [
            'id' => 'id',
            'title' => 'title',
            'content' => 'content',
            'embedding' => 'embedding',
        ],
    ]);

    $summary = null;
    $empty = new SummarizedResult($summary, [], []);

    $client = m::mock(ClientInterface::class);
    $client->shouldReceive('run')
        ->once()
        ->withArgs(function (string $cypher, array $params) {
            return str_contains($cypher, 'MERGE (d:Document {id: $id})')
                && $params['id'] === 'faq-1'
                && $params['title'] === 'Billing'
                && $params['content'] === 'Refunds take 5 days.'
                && $params['embedding'] === [0.1, 0.2];
        })
        ->andReturn($empty);

    $store = new DocumentStore($client);
    $store->upsert([
        'id' => 'faq-1',
        'title' => 'Billing',
        'content' => 'Refunds take 5 days.',
        'embedding' => [0.1, 0.2],
    ]);
});
