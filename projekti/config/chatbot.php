<?php

return [
    'provider' => env('CHATBOT_PROVIDER', 'openai'),
    'openai_key' => env('OPENAI_API_KEY'),
    'openai_model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
    'openai_url' => env('OPENAI_API_URL', 'https://api.openai.com/v1/chat/completions'),
    'openai_timeout' => env('OPENAI_TIMEOUT', 30),
    'ollama_url' => env('CHATBOT_OLLAMA_URL', 'http://127.0.0.1:11434/api/chat'),
    'ollama_model' => env('CHATBOT_OLLAMA_MODEL', 'qwen3:1.7b'),
    'ollama_timeout' => env('CHATBOT_OLLAMA_TIMEOUT', 90),
    'case_assistant_ollama_timeout' => env('CASE_ASSISTANT_OLLAMA_TIMEOUT', 120),
    'profile_assistant_ollama_timeout' => env('PROFILE_ASSISTANT_OLLAMA_TIMEOUT', 120),
];
