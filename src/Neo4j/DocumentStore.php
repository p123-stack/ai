<?php

namespace Laravel\Ai\Neo4j;

use Laudis\Neo4j\Contracts\ClientInterface;
use Laudis\Neo4j\Databags\SummarizedResult;
use RuntimeException;

class DocumentStore
{
    public function __construct(
        protected ClientInterface $client,
    ) {}

    /**
     * Verify the Neo4j connection is reachable.
     */
    public function verifyConnection(): bool
    {
        $this->client->run('RETURN 1 AS ok');

        return true;
    }

    /**
     * Create the vector index if it does not already exist.
     */
    public function ensureVectorIndex(): void
    {
        $indexName = $this->indexName();
        $label = $this->documentLabel();
        $embeddingProperty = $this->property('embedding');
        $dimensions = (int) config('neo4j.embedding_dimensions', 1536);

        $this->client->run(<<<CYPHER
            CREATE VECTOR INDEX `{$indexName}` IF NOT EXISTS
            FOR (d:{$label}) ON (d.{$embeddingProperty})
            OPTIONS {indexConfig: {
                `vector.dimensions`: {$dimensions},
                `vector.similarity_function`: 'cosine'
            }}
        CYPHER);
    }

    /**
     * Upsert a document node with an embedding vector.
     *
     * @param  array{id: string, title: string, content: string, embedding: list<float>}  $document
     */
    public function upsert(array $document): void
    {
        $label = $this->documentLabel();
        $id = $this->property('id');
        $title = $this->property('title');
        $content = $this->property('content');
        $embedding = $this->property('embedding');

        $this->client->run(<<<CYPHER
            MERGE (d:{$label} {{$id}: \$id})
            SET d.{$title} = \$title,
                d.{$content} = \$content,
                d.{$embedding} = \$embedding,
                d.updated_at = datetime()
        CYPHER, [
            'id' => $document['id'],
            'title' => $document['title'],
            'content' => $document['content'],
            'embedding' => $document['embedding'],
        ]);
    }

    /**
     * Delete a document by ID.
     */
    public function delete(string $id): bool
    {
        $label = $this->documentLabel();
        $idProperty = $this->property('id');

        $result = $this->client->run(<<<CYPHER
            MATCH (d:{$label} {{$idProperty}: \$id})
            DETACH DELETE d
            RETURN count(*) AS deleted
        CYPHER, ['id' => $id]);

        return (int) $result->first()->get('deleted') > 0;
    }

    /**
     * Search documents by embedding similarity.
     *
     * @param  list<float>  $embedding
     * @return list<array{id: string, title: string, content: string, score: float}>
     */
    public function search(array $embedding, ?int $limit = null): array
    {
        $limit ??= (int) config('neo4j.retrieval_limit', 5);
        $indexName = $this->indexName();
        $id = $this->property('id');
        $title = $this->property('title');
        $content = $this->property('content');

        $result = $this->client->run(<<<CYPHER
            CALL db.index.vector.queryNodes(\$indexName, \$limit, \$embedding)
            YIELD node, score
            RETURN node.{$id} AS id, node.{$title} AS title, node.{$content} AS content, score
            ORDER BY score DESC
        CYPHER, [
            'indexName' => $indexName,
            'limit' => $limit,
            'embedding' => $embedding,
        ]);

        return $this->mapSearchResults($result);
    }

    /**
     * Count stored documents.
     */
    public function count(): int
    {
        $label = $this->documentLabel();

        $result = $this->client->run("MATCH (d:{$label}) RETURN count(d) AS count");

        return (int) $result->first()->get('count');
    }

    /**
     * Delete all document nodes.
     */
    public function clear(): void
    {
        $label = $this->documentLabel();

        $this->client->run("MATCH (d:{$label}) DETACH DELETE d");
    }

    /**
     * @return list<array{id: string, title: string, content: string, score: float}>
     */
    protected function mapSearchResults(SummarizedResult $result): array
    {
        $documents = [];

        foreach ($result as $record) {
            $documents[] = [
                'id' => (string) $record->get('id'),
                'title' => (string) $record->get('title'),
                'content' => (string) $record->get('content'),
                'score' => (float) $record->get('score'),
            ];
        }

        return $documents;
    }

    protected function indexName(): string
    {
        return (string) config('neo4j.vector_index', 'document_embeddings');
    }

    protected function documentLabel(): string
    {
        $label = (string) config('neo4j.documents.label', 'Document');

        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $label)) {
            throw new RuntimeException("Invalid Neo4j document label [{$label}].");
        }

        return $label;
    }

    protected function property(string $key): string
    {
        $property = (string) config("neo4j.documents.properties.{$key}", $key);

        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $property)) {
            throw new RuntimeException("Invalid Neo4j document property [{$property}].");
        }

        return $property;
    }
}
