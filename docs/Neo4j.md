# Neo4j Vector RAG for Laravel AI

This branch adds **Neo4j document storage and vector retrieval** to Laravel AI so agents can opt into RAG against a Neo4j vector index.

> **Review note:** This PR targets a personal fork (`p123-stack/ai`) for evaluation — not upstream `laravel/ai`. Neo4j support is optional (`laudis/neo4j-php-client`).

## Install

```bash
composer require laudis/neo4j-php-client

php artisan vendor:publish --tag=neo4j-ai-config

# .env
NEO4J_URI=neo4j+s://...
NEO4J_USERNAME=neo4j
NEO4J_PASSWORD=
NEO4J_DATABASE=neo4j
NEO4J_VECTOR_INDEX=document_embeddings
NEO4J_EMBEDDING_DIMENSIONS=1536
NEO4J_RETRIEVAL_LIMIT=5

php artisan neo4j:ai:install
php artisan neo4j:ai:import --path=/path/to/documents.json
```

## Usage

### Document store + retrieval

```php
use Laravel\Ai\Neo4j\Neo4j;

Neo4j::documents()->upsert([
    'id' => 'faq-1',
    'title' => 'Billing',
    'content' => '...',
    'embedding' => $embedding, // or generate via Laravel\Ai\Embeddings
]);

$docs = Neo4j::retrieve('How do refunds work?', limit: 5);
```

### Opt-in on an agent

```php
use Laravel\Ai\Concerns\Promptable;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Neo4j\Concerns\RetrievesWithNeo4j;

class SupportAgent implements Agent, Conversational
{
    use Promptable;
    use RetrievesWithNeo4j; // RAG context injected before the LLM call
}
```

Agents that use `RetrievesWithNeo4j` automatically receive the `RetrieveFromNeo4j` middleware (same pattern as `RemembersConversations`).

## Boundary

| Owns | Does not own |
|------|----------------|
| Neo4j connection, vector index, document upsert/search | LLM providers / embeddings config (`config/ai.php`) |
| RAG context injection via agent concern | Chat UI, auth, product prompts |
| Artisan `neo4j:ai:install` / `neo4j:ai:import` | GraphRAG / memory (roadmap) |

Embeddings and generation stay in Laravel AI. Neo4j stores and retrieves vectors.

## Design docs

See [docs/Neo4j-Laravel-AI-DX-Proposal.md](Neo4j-Laravel-AI-DX-Proposal.md) for the full package DX proposal this implementation follows.
