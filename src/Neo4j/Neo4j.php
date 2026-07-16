<?php

namespace Laravel\Ai\Neo4j;

use Laudis\Neo4j\Contracts\ClientInterface;
use Laravel\Ai\Neo4j\Contracts\DocumentRetriever;

class Neo4j
{
    /**
     * Get the low-level Laudis Neo4j client.
     */
    public static function client(): ClientInterface
    {
        return resolve(ClientInterface::class);
    }

    /**
     * Get the document store.
     */
    public static function documents(): DocumentStore
    {
        return resolve(DocumentStore::class);
    }

    /**
     * Retrieve documents for a natural-language query.
     *
     * @return list<RetrievedDocument>
     */
    public static function retrieve(string $query, ?int $limit = null): array
    {
        return resolve(DocumentRetriever::class)->retrieve($query, $limit);
    }
}
