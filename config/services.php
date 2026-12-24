<?php

return [
    'edumentor_ai' => [
        'provider' => env('EDUMENTOR_AI_PROVIDER', 'ollama'),
        'api_key' => env('EDUMENTOR_AI_API_KEY'),
        'model' => env('EDUMENTOR_AI_MODEL', 'llama3.2:3b'),
        'endpoint' => env('EDUMENTOR_AI_ENDPOINT', 'http://127.0.0.1:11434/api/chat'),
        'top_k' => (int) env('EDUMENTOR_RAG_TOP_K', 4),
        'timeout' => (int) env('EDUMENTOR_AI_TIMEOUT', 60),
    ],
];
