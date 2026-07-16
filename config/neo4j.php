<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Neo4j Connection
    |--------------------------------------------------------------------------
    |
    | Configure the Neo4j Aura or self-hosted instance used for document
    | storage and vector retrieval. Embeddings are generated via Laravel AI;
    | this config only covers the graph database connection and index.
    |
    */

    'uri' => env('NEO4J_URI', 'neo4j+s://localhost'),

    'username' => env('NEO4J_USERNAME', 'neo4j'),

    'password' => env('NEO4J_PASSWORD', ''),

    'database' => env('NEO4J_DATABASE'),

    /*
    |--------------------------------------------------------------------------
    | Vector Index
    |--------------------------------------------------------------------------
    */

    'vector_index' => env('NEO4J_VECTOR_INDEX', 'document_embeddings'),

    'embedding_dimensions' => (int) env('NEO4J_EMBEDDING_DIMENSIONS', 1536),

    'retrieval_limit' => (int) env('NEO4J_RETRIEVAL_LIMIT', 5),

    /*
    |--------------------------------------------------------------------------
    | Document Schema
    |--------------------------------------------------------------------------
    |
    | Sensible defaults for :Document nodes. Override labels / property maps
    | when integrating with an existing graph model.
    |
    */

    'documents' => [
        'label' => 'Document',
        'properties' => [
            'id' => 'id',
            'title' => 'title',
            'content' => 'content',
            'embedding' => 'embedding',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Features
    |--------------------------------------------------------------------------
    */

    'features' => [
        'retrieval' => true,
        'memory' => false,
    ],

];
