<?php

namespace Laravel\Ai\Neo4j;

use Laravel\Ai\Neo4j\Contracts\DocumentRetriever;

class FakeDocumentRetriever implements DocumentRetriever
{
    /**
     * @param  list<RetrievedDocument>  $documents
     */
    public function __construct(
        protected array $documents = [],
    ) {}

    /**
     * {@inheritdoc}
     */
    public function retrieve(string $query, ?int $limit = null): array
    {
        $limit ??= count($this->documents);

        return array_slice($this->documents, 0, $limit);
    }
}
