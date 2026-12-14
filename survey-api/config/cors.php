<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    */

    'paths' => [
        'api/*',
        'sanctum/csrf-cookie',
        'storage/*',
    ],

    'allowed_methods' => [
        '*',
    ],

    'allowed_origins' => [
        'http://localhost:5173',   // Vue dev server (Vite)
        'http://127.0.0.1:5173',   // Vue dev server (Vite via IP)
        'http://localhost:3000',   // React / other dev
        'http://127.0.0.1:3000',   // React / other dev via IP
        'http://localhost:8000',   // Laravel dev server
        'http://127.0.0.1:8000',   // Laravel dev server via IP
        'https://survey.volcussoft.com',
        'https://csis.prabhuinsurance.com',
        'capacitor://localhost',   // Capacitor iOS
        'http://localhost',        // Capacitor Android
        'https://localhost',
        'http://192.168.0.122:5173',
    ],

    'allowed_origins_patterns' => [
        '#^http://localhost(:\d+)?$#',
        '#^http://127\.0\.0\.1(:\d+)?$#',
        '#^https://localhost(:\d+)?$#',
    ],

    'allowed_headers' => [
        '*',
    ],

    'exposed_headers' => [
        'X-CSRF-TOKEN',
    ],

    // Browsers reuse the CORS preflight instead of repeating it before every API call.
    'max_age' => 7200,

    'supports_credentials' => true,

];
