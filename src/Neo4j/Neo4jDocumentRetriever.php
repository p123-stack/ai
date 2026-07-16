<?php

namespace Laravel\Ai\Neo4j;

use Illuminate\Support\Str;
use Laravel\Ai\Neo4j\Contracts\DocumentRetriever;

class Neo4jDocumentRetriever implements DocumentRetriever
{
    public function __construct(
        protected DocumentStore $store,
    ) {}

    /**
     * {@inheritdoc}
     */
    public function retrieve(string $query, ?int $limit = null): array
    {
        $limit ??= (int) config('neo4j.retrieval_limit', 5);

        $embedding = $this->embedQuery($query);
        $results = $this->store->search($embedding, $limit);

        return array_map(
            fn (array $document) => new RetrievedDocument(
                id: $document['id'],
                title: $document['title'],
                content: $document['content'],
                score: $document['score'],
            ),
            $results,
        );
    }

    /**
     * @return list<float>
     */
    protected function embedQuery(string $query): array
    {
        $dimensions = (int) config('neo4j.embedding_dimensions', 1536);

        return Str::of($query)->toEmbeddings(dimensions: $dimensions);
    }
}
