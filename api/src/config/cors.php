<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource
    | sharing or "CORS".  This determines what cross-origin operations may
    | execute in web browsers.  You are free to adjust these settings
    | as needed for your application.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // Allow requests from the configured frontend domain.  You can
    // specify multiple origins by separating them with commas.  The
    // default of '*' allows any origin which is helpful during
    // development.
    'allowed_origins' => [env('CORS_ALLOWED_ORIGINS', '*')],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];