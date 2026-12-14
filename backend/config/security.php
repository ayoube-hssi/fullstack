<?php

return [

    /*
    |--------------------------------------------------------------------------
    | HTTP Strict Transport Security
    |--------------------------------------------------------------------------
    |
    | HSTS is enabled by default so the header is present in curl checks, both
    | locally and behind a TLS-terminating proxy in production. Browsers only
    | honour it on HTTPS responses.
    |
    */

    'hsts' => [
        'enabled' => env('SECURITY_HSTS_ENABLED', true),
        'max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),
        'include_subdomains' => env('SECURITY_HSTS_INCLUDE_SUBDOMAINS', true),
    ],

    /*
    | Origins allowed by the Content-Security-Policy connect-src directive.
    | Keep in sync with FRONTEND_URL / APP_URL of the deployed environment.
    |
    */

    'connect_origins' => array_values(array_unique(array_filter([
        'http://localhost:5173',
        env('FRONTEND_URL', 'http://localhost:5173'),
        env('APP_URL', 'http://localhost:8000'),
    ]))),

];
