<?php

return [
    'ollama' => [
        'base'  => env('OLLAMA_BASE', 'http://127.0.0.1:11434'),
        'model' => env('OLLAMA_MODEL', 'qwen2.5:7b-instruct'),
    ],
];
