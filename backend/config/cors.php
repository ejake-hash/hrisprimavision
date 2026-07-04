<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | The React SPA/PWA (frontend) is served from a different origin than this
    | API, so it needs CORS. We use Bearer tokens (not cookies), therefore
    | `supports_credentials` stays false and origins are restricted to the
    | frontend URL from the environment.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_filter([
        env('FRONTEND_URL', 'http://localhost:5173'),
    ]),

    // In dev, allow any localhost/127.0.0.1 port so a shifted Vite port
    // (e.g. 5174 when 5173 is taken) does not silently break the SPA.
    'allowed_origins_patterns' => env('APP_ENV') === 'production'
        ? []
        : ['/^http:\/\/(localhost|127\.0\.0\.1):\d+$/'],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
