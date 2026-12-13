<?php

// CORS: lets the attendance PWA (running in the browser) call our API.
// Only the API routes are opened; '*' is fine for a local class demo.
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => ['*'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];