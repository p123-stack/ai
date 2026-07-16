<?php

namespace Laravel\Ai\Neo4j\Concerns;

trait RetrievesWithNeo4j
{
    /**
     * Get the maximum number of Neo4j documents to retrieve for RAG context.
     */
    public function neo4jLimit(): int
    {
        return (int) config('neo4j.retrieval_limit', 5);
    }
}
