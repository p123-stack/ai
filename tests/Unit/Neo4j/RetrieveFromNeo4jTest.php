<?php

uses(Tests\Neo4jTestCase::class);

use Laravel\Ai\Neo4j\FakeDocumentRetriever;
use Laravel\Ai\Neo4j\Middleware\RetrieveFromNeo4j;
use Laravel\Ai\Neo4j\RetrievedDocument;
use Laravel\Ai\Prompts\AgentPrompt;
use Laravel\Ai\Providers\OpenAiProvider;
use Mockery as m;
use Laravel\Ai\Contracts\Agent;

it('injects retrieved neo4j context into the agent prompt', function () {
    $retriever = new FakeDocumentRetriever([
        new RetrievedDocument('doc-1', 'What is RAG?', 'RAG combines retrieval with generation.', 0.91),
    ]);

    $agent = m::mock(Agent::class);
    $provider = m::mock(OpenAiProvider::class);

    $prompt = new AgentPrompt(
        agent: $agent,
        prompt: 'What is RAG?',
        attachments: [],
        provider: $provider,
        model: 'gpt-4o',
    );

    $middleware = new RetrieveFromNeo4j($retriever);

    $revised = null;

    $middleware->handle($prompt, function (AgentPrompt $nextPrompt) use (&$revised) {
        $revised = $nextPrompt;

        return 'ok';
    });

    expect($revised)->toBeInstanceOf(AgentPrompt::class)
        ->and($revised->prompt)->toContain('Retrieved Context')
        ->and($revised->prompt)->toContain('What is RAG?')
        ->and($revised->prompt)->toContain('RAG combines retrieval with generation.')
        ->and($revised->prompt)->toContain('## User Question');
});

it('handles empty retrieval results gracefully', function () {
    $retriever = new FakeDocumentRetriever([]);

    $agent = m::mock(Agent::class);
    $provider = m::mock(OpenAiProvider::class);

    $prompt = new AgentPrompt(
        agent: $agent,
        prompt: 'Unknown topic',
        attachments: [],
        provider: $provider,
        model: 'gpt-4o',
    );

    $middleware = new RetrieveFromNeo4j($retriever);

    $revised = null;

    $middleware->handle($prompt, function (AgentPrompt $nextPrompt) use (&$revised) {
        $revised = $nextPrompt;

        return 'ok';
    });

    expect($revised->prompt)->toContain('No relevant documents were found');
});
