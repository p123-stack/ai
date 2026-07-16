<?php

namespace Laravel\Ai\Neo4j\Contracts;

use Laravel\Ai\Neo4j\RetrievedDocument;

interface DocumentRetriever
{
    /**
     * Retrieve relevant documents for the given query.
     *
     * @return list<RetrievedDocument>
     */
    public function retrieve(string $query, ?int $limit = null): array;
}
