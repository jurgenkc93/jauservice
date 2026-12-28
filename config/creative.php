<?php

return [
    'enabled' => env('CREATIVE_ENABLED', false),
    'max_calls' => (int) env('CREATIVE_MAX_CALLS', 1),
    'max_usd_cents' => (int) env('CREATIVE_MAX_USD_CENTS', 0),
    'providers' => [
        'gemini' => ['model' => env('CREATIVE_GEMINI_IMAGE', 'gemini-3.1-flash-image'), 'ready' => env('CREATIVE_GEMINI_READY', false), 'cents' => env('CREATIVE_GEMINI_CENTS')],
        'openai' => ['model' => env('CREATIVE_OPENAI_IMAGE', 'gpt-image-2.5-flare'), 'ready' => env('CREATIVE_OPENAI_READY', false), 'cents' => env('CREATIVE_OPENAI_CENTS')],
        'text' => ['model' => env('CREATIVE_GEMINI_TEXT', 'gemini-3.6-flash'), 'ready' => env('CREATIVE_GEMINI_READY', false), 'cents' => env('CREATIVE_TEXT_CENTS')],
    ],
];
