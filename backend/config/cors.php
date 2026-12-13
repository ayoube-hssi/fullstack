<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Options
    |--------------------------------------------------------------------------
    |
    | The SPA is a first-party client served from FRONTEND_URL. Wildcard
    | origins are deliberately avoided and credentials are enabled so the
    | Sanctum session cookie can be sent cross-origin (localhost:5173 → 8000).
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [env('FRONTEND_URL', 'http://localhost:5173')],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => ['Content-Disposition'],

    'max_age' => 0,

    'supports_credentials' => true,

];
