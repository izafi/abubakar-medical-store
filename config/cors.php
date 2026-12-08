<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    | Mirrors backEnd/server.js allowed origins, methods, headers, and cookie
    | credential rules for Abu Bakar Medical Store.
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_unique(array_filter([
        env('CLIENT_URL', 'http://localhost:8000'),
        env('APP_URL', 'http://localhost:8000'),
        'https://abubakarpharmacy.com',
        'http://abubakarpharmacy.com',
        'https://www.abubakarpharmacy.com',
        'http://www.abubakarpharmacy.com',
        'http://localhost:8000',
        'http://127.0.0.1:8000',
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://localhost:3000',
    ]))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With', 'X-CSRF-TOKEN', 'X-XSRF-TOKEN', 'Accept'],

    'exposed_headers' => ['Set-Cookie'],

    'max_age' => 86400,

    'supports_credentials' => true,

];
