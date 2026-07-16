<?php

namespace Laravel\Ai\Neo4j;

readonly class RetrievedDocument
{
    public function __construct(
        public string $id,
        public string $title,
        public string $content,
        public float $score,
    ) {}
}
