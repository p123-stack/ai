<?php

uses(Tests\Neo4jTestCase::class);

use Laravel\Ai\Neo4j\FakeDocumentRetriever;
use Laravel\Ai\Neo4j\Neo4j;
use Laravel\Ai\Neo4j\RetrievedDocument;
use Laravel\Ai\Neo4j\Contracts\DocumentRetriever;

it('retrieves documents through the neo4j facade', function () {
    $this->app->instance(DocumentRetriever::class, new FakeDocumentRetriever([
        new RetrievedDocument('1', 'Neo4j Vectors', 'Vector indexes enable similarity search.', 0.88),
    ]));

    $docs = Neo4j::retrieve('How do vector indexes work?', limit: 1);

    expect($docs)->toHaveCount(1)
        ->and($docs[0]->title)->toBe('Neo4j Vectors')
        ->and($docs[0]->score)->toBe(0.88);
});
