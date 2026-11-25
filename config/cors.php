<?php

// The storefront reads /api/* from another origin. Restrict to your real domain(s) in production:
// CORS_ALLOWED_ORIGINS=https://your-storefront.example,https://www.your-storefront.example
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'OPTIONS'],
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', '*'))))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
