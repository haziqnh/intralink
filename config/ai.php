<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default AI Provider Names (Confirmed Decision #2)
    |--------------------------------------------------------------------------
    | Primary offline driver: Local Ollama (qwen2.5:7b-instruct-q4_K_M + nomic-embed-text)
    | Secondary fallback: Google Gemini free tier (explicitly opt-in via .env)
    */
    'default' => env('AI_PROVIDER', 'ollama'),
    'default_for_images' => env('AI_FALLBACK_PROVIDER', 'gemini'),
    'default_for_audio' => 'openai',
    'default_for_transcription' => 'openai',
    'default_for_embeddings' => env('AI_EMBEDDING_PROVIDER', 'ollama'),
    'default_for_reranking' => 'cohere',
    'default_for_classification' => 'typesafe',

    'fallback' => [
        'enabled' => (bool) env('AI_FALLBACK_ENABLED', false),
        'provider' => env('AI_FALLBACK_PROVIDER', 'gemini'),
    ],

    'caching' => [
        'embeddings' => [
            'cache' => false,
            'store' => env('CACHE_STORE', 'database'),
            'individually' => true,
        ],
    ],

    'providers' => [
        'ollama' => [
            'driver' => 'ollama',
            'key' => env('OLLAMA_API_KEY', ''),
            'url' => env('OLLAMA_BASE_URL', env('OLLAMA_URL', 'http://127.0.0.1:11434')),
            'models' => [
                'text' => [
                    'default' => env('OLLAMA_CHAT_MODEL', 'qwen2.5:7b-instruct-q4_K_M'),
                ],
                'embeddings' => [
                    'default' => env('OLLAMA_EMBED_MODEL', 'nomic-embed-text'),
                ],
            ],
            'options' => [
                'num_ctx' => (int) env('OLLAMA_NUM_CTX', 4096),
                'temperature' => 0.2,
                'timeout' => (int) env('OLLAMA_TIMEOUT_SECONDS', 45),
            ],
        ],

        'gemini' => [
            'driver' => 'gemini',
            'key' => env('GEMINI_API_KEY'),
            'url' => env('GEMINI_URL', 'https://generativelanguage.googleapis.com/v1beta/'),
            'models' => [
                'text' => [
                    'default' => env('GEMINI_CHAT_MODEL', 'gemini-2.5-flash'),
                ],
                'embeddings' => [
                    'default' => env('GEMINI_EMBED_MODEL', 'gemini-embedding-001'),
                    'dimensions' => (int) env('GEMINI_EMBED_DIMENSIONS', 768),
                ],
            ],
        ],
    ],

];
