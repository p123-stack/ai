# Neo4j for Laravel AI – Package Developer Experience Proposal

| | |
|---|---|
| **Status** | Draft for review |
| **Audience** | Package consumers, Laravel AI maintainers, Neo4j partners |
| **Scope** | Developer experience and API surface (not implementation) |
| **Informed by** | Existing Laravel AI + Neo4j RAG proof of concept |

---

## Executive Summary

This proposal defines the ideal developer experience for a reusable **Neo4j store package for Laravel AI**.

Laravel applications already choose agents, prompts, providers, and UI. The package should not invent a second AI stack. It should own what Neo4j is uniquely good at: **connection, document storage, vector indexes, and retrieval** that agents can opt into as **context (RAG)** or, later, **memory**.

**v1 ships vector RAG + document store.** Memory, GraphRAG, and hybrid search are additive on the same DX so the package can become the canonical Neo4j integration for Laravel AI without rewriting how developers use it.

---

## Goals

| Goal | Detail |
|------|--------|
| Official Neo4j store for Laravel AI | Connection, vector indexes, document upsert, retrieval |
| Pluggable context / memory | Agents keep control; Neo4j injects knowledge on demand |
| Familiar Laravel DX | Composer, config publish, Artisan, facades/traits, contracts |
| Thin public surface | No controllers, Blade, or chat UI inside the package |
| Extensible without churn | Contracts and strategies leave room for GraphRAG, memory, hybrid search |

**Out of scope for the package:** LLM provider configuration, chat UIs, authentication/authorization of end-user apps, and rigid Eloquent-style graph models.

---

## Installation

```bash
composer require neo4j/laravel-ai   # name TBD; peers: laravel/ai, laudis/neo4j-php-client

php artisan vendor:publish --tag=neo4j-ai-config

php artisan neo4j:ai:install       # verify connection, create vector index (idempotent)
```

- Package auto-discovery registers the service provider.
- Optional seeding: `php artisan neo4j:ai:import` (path / demo corpus TBD).
- Install must be safe to re-run (idempotent index creation, clear connection errors).

---

## Configuration

### Environment (`.env`)

```env
NEO4J_URI=neo4j+s://...
NEO4J_USERNAME=neo4j
NEO4J_PASSWORD=
NEO4J_DATABASE=neo4j
NEO4J_VECTOR_INDEX=document_embeddings
NEO4J_EMBEDDING_DIMENSIONS=1536
NEO4J_RETRIEVAL_LIMIT=5
```

### Config file (`config/neo4j.php`)

Recommended keys (illustrative):

```php
return [
    'uri' => env('NEO4J_URI', 'neo4j+s://localhost'),
    'username' => env('NEO4J_USERNAME', 'neo4j'),
    'password' => env('NEO4J_PASSWORD', ''),
    'database' => env('NEO4J_DATABASE'),

    'vector_index' => env('NEO4J_VECTOR_INDEX', 'document_embeddings'),
    'embedding_dimensions' => (int) env('NEO4J_EMBEDDING_DIMENSIONS', 1536),
    'retrieval_limit' => (int) env('NEO4J_RETRIEVAL_LIMIT', 5),

    'documents' => [
        'label' => 'Document',
        'properties' => [
            'id' => 'id',
            'title' => 'title',
            'content' => 'content',
            'embedding' => 'embedding',
        ],
    ],

    'features' => [
        'retrieval' => true,
        'memory' => false,
    ],
];
```

**Embedding providers stay in `config/ai.php`.** This package does not configure OpenAI (or any other) provider; it consumes embeddings through Laravel AI.

---

## Public API

Stay thin: facades/services, DTOs, contracts, Artisan commands—not HTTP or views.

| Surface | Role |
|---------|------|
| `Neo4j::client()` | Low-level Laudis client (escape hatch) |
| `Neo4j::documents()->upsert / search / delete` | Document store + vector search |
| `Neo4j::retrieve($query, limit: ?)` | Embed → search → `RetrievedDocument[]` |
| `RetrievesWithNeo4j` | Agent concern: inject RAG context before the prompt |
| `RemembersWithNeo4j` | Agent concern: persist / recall conversational memory (post-v1) |
| `DocumentRetriever` contract | Swap implementations; default = Neo4j |

### Enabling retrieval or memory on an agent

```php
class SupportAgent implements Agent, Conversational
{
    use Promptable;
    use RetrievesWithNeo4j;   // RAG
    // use RemembersWithNeo4j; // long-term memory (later)
}
```

- Opt-in via **traits** (or middleware if Laravel AI prefers that pattern).
- Config supplies defaults (`limit`, index); agents may override (e.g. `neo4jLimit(): int`).
- No global auto-RAG: developers choose which agents talk to Neo4j.

### Example snippets

```php
Neo4j::documents()->upsert([
    'id' => 'faq-1',
    'title' => 'Billing',
    'content' => '...',
]); // package embeds via Laravel AI unless embedding is provided

$docs = Neo4j::retrieve('How do refunds work?', limit: 5);

SupportAgent::make()->prompt('How do refunds work?');
// → embed query → Neo4j vector search → inject context → LLM stream/prompt
```

---

## Flow Diagram

### Request path (high level)

```text
Agent prompt
    │
    ▼
┌─────────────────────┐
│ Memory recall       │  optional (RemembersWithNeo4j)
│ (conversation /     │
│  entity nodes)      │
└─────────┬───────────┘
          │
          ▼
┌─────────────────────┐
│ Embed query         │  Laravel AI embeddings
└─────────┬───────────┘
          │
          ▼
┌─────────────────────┐
│ Neo4j vector index  │  db.index.vector.queryNodes
│ → RetrievedDocument │
└─────────┬───────────┘
          │
          ▼
┌─────────────────────┐
│ Format context      │  package / agent concern
│ inject into prompt  │
└─────────┬───────────┘
          │
          ▼
┌─────────────────────┐
│ LLM generate/stream │  Laravel AI agent
└─────────┬───────────┘
          │
          ▼
┌─────────────────────┐
│ Memory write        │  optional
└─────────────────────┘
```

**Boundary:** storage and search stay in Neo4j; embeddings and generation stay in Laravel AI.

### Mermaid (for docs / PR previews)

```mermaid
flowchart TD
    A[Agent prompt] --> B{Memory enabled?}
    B -->|yes| C[Recall from Neo4j]
    B -->|no| D[Embed query via Laravel AI]
    C --> D
    D --> E[Neo4j vector index search]
    E --> F[Format RAG context]
    F --> G[LLM generate / stream]
    G --> H{Memory enabled?}
    H -->|yes| I[Write memory to Neo4j]
    H -->|no| J[Return response]
    I --> J
```

---

## Design Decisions

1. **Laravel AI is the AI layer**  
   Embeddings and agents live there. Neo4j is store + graph, not a competing SDK.

2. **Opt-in on agents**  
   Traits/middleware keep RAG explicit. No silent global middleware that wraps every prompt.

3. **Schema conventions, not rigid models**  
   Sensible defaults (`:Document` with `id`, `title`, `content`, `embedding`); labels and property maps are overridable in config.

4. **Contract-first retrieval**  
   `DocumentRetriever` enables fakes in tests, alternate backends, and future GraphRAG strategies without changing agent DX.

5. **No chat UI**  
   The package is infrastructure. Apps own routes, auth, Blade/Livewire/Inertia, and product-specific prompt safety.

6. **Idempotent install**  
   `neo4j:ai:install` verifies connectivity and creates the vector index with `IF NOT EXISTS` so onboarding is repeatable.

---

## Future Roadmap

| Phase | Capability | Notes |
|-------|------------|--------|
| **v1** | Vector RAG + document store | Upsert, retrieve, agent trait, Artisan install/import |
| **v1.x** | Hybrid search | Vector + full-text + score fusion behind the same `Retriever` |
| **v2** | Memory | `RemembersWithNeo4j`; conversation/entity nodes; same client |
| **v2+** | GraphRAG | Cypher expand / community context after vector hit (`GraphRagStrategy`) |
| **Later** | Agent tools | Optional tools (`search_knowledge`, guarded `run_cypher`) |

Ship v1 as **vector RAG + document store**; memory and GraphRAG as additive concerns on the same package so this can grow into the canonical Neo4j integration for Laravel AI **without rewriting the DX**.

---

## Open Questions (for review)

- Final Composer package name and namespace (`neo4j/laravel-ai` vs alternatives).
- Trait vs middleware as the preferred Laravel AI extension point.
- Whether document import should ship with a demo corpus or only accept app-provided sources.
- Minimum Neo4j version (vector index requirements) to declare in docs and `neo4j:ai:install` checks.

---

## Summary for Reviewers

Developers should experience:

1. `composer require` → publish config → set `.env` → `neo4j:ai:install`
2. Upsert documents (or import) into Neo4j
3. Add `RetrievesWithNeo4j` to the agents that need RAG
4. Keep prompts, providers, and UI in their app

That is the package boundary: **Neo4j for knowledge and memory; Laravel AI for intelligence.**
