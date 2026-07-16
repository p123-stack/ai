<?php

namespace Laravel\Ai\Neo4j\Middleware;

use Closure;
use Laravel\Ai\Neo4j\Contracts\DocumentRetriever;
use Laravel\Ai\Neo4j\Concerns\RetrievesWithNeo4j;
use Laravel\Ai\Neo4j\RetrievedDocument;
use Laravel\Ai\Prompts\AgentPrompt;

class RetrieveFromNeo4j
{
    public function __construct(
        protected DocumentRetriever $retriever,
    ) {}

    /**
     * Inject Neo4j RAG context into the agent prompt.
     */
    public function handle(AgentPrompt $prompt, Closure $next)
    {
        if (! config('neo4j.features.retrieval', true)) {
            return $next($prompt);
        }

        $limit = $this->resolveLimit($prompt);
        $documents = $this->retriever->retrieve($prompt->prompt, $limit);

        return $next($prompt->revise($this->buildPrompt($documents, $prompt->prompt)));
    }

    protected function resolveLimit(AgentPrompt $prompt): int
    {
        $agent = $prompt->agent;

        if (in_array(RetrievesWithNeo4j::class, class_uses_recursive($agent), true)
            && method_exists($agent, 'neo4jLimit')) {
            return $agent->neo4jLimit();
        }

        return (int) config('neo4j.retrieval_limit', 5);
    }

    /**
     * @param  list<RetrievedDocument>  $documents
     */
    protected function buildPrompt(array $documents, string $question): string
    {
        $context = $this->formatContext($documents);

        return <<<PROMPT
{$context}

---

## User Question

{$question}

Please answer the question using only the retrieved context above. If the context does not contain enough information, say so clearly.
PROMPT;
    }

    /**
     * @param  list<RetrievedDocument>  $documents
     */
    protected function formatContext(array $documents): string
    {
        if ($documents === []) {
            return 'No relevant documents were found in the knowledge base.';
        }

        $sections = ["## Retrieved Context\n"];

        foreach ($documents as $index => $document) {
            $number = $index + 1;
            $sections[] = "### [{$number}] {$document->title}";
            $sections[] = $document->content;
            $sections[] = '';
        }

        return implode("\n", $sections);
    }
}
