<?php

// Wayfarer Agent configuration (Phase 0).
// All secrets come from .env — nothing is hardcoded.

return [
    // Active LLM provider + credentials.
    // provider: 'deepseek' (OpenAI-compatible, default) or 'anthropic'.
    'llm' => [
        'provider' => env('LLM_PROVIDER', 'deepseek'),
        'api_key' => env('DEEPSEEK_API_KEY', env('ANTHROPIC_API_KEY')),
        'model' => env('DEEPSEEK_MODEL', 'deepseek-chat'),
        'base_url' => env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com'),
        'max_tokens' => (int) env('LLM_MAX_TOKENS', 8192),
        'max_tool_rounds' => (int) env('LLM_MAX_TOOL_ROUNDS', 16),
    ],

    // Anthropic Messages API (used only when LLM_PROVIDER=anthropic).
    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-4-20250514'),
        'max_tokens' => 4096,
        'max_tool_rounds' => 8,
        'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com/v1/messages'),
        'version' => '2023-06-01',
    ],

    // POI search via Photon (Komoot, OSM-based) — free, no key, CN-friendly.
    'poi' => [
        'base_url' => env('POI_BASE_URL', 'https://photon.komoot.io/api'),
        'rate_limit_ms' => 250,
        'cache_ttl' => 86400,
    ],

    // OpenRouteService routing — free tier needs an API key.
    'openrouteservice' => [
        'api_key' => env('OPENROUTESERVICE_API_KEY'),
        'base_url' => env('OPENROUTESERVICE_BASE_URL', 'https://api.openrouteservice.org/v2/directions'),
        'cache_ttl' => 86400,
    ],

    // FX rates — free endpoint, no key required (exchangerate.host is swappable via env).
    'fx' => [
        'base_url' => env('FX_BASE_URL', 'https://open.er-api.com/v6'),
        'api_key' => env('EXCHANGE_RATE_API_KEY'),
        'cache_ttl' => 3600,
    ],

    // Timezone for itinerary times (ICS export uses TZID). Defaults to Beijing time.
    'itinerary_timezone' => env('ITINERARY_TIMEZONE', 'Asia/Shanghai'),
];
