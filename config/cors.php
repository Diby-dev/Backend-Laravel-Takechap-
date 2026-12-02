
<?php

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // The public Vercel domain and local Vite servers allowed to call this API.
    'allowed_origins' => [
        'https://takechaptest1.vercel.app',
        'http://127.0.0.1:5173',
        'http://localhost:5173',
    ],

    // Covers the immutable Vercel production deployment URL as well.
    'allowed_origins_patterns' => [
        '#^https://frontend-react-takechap-[a-z0-9-]+\.vercel\.app$#',
    ],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
