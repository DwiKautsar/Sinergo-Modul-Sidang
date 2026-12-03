<?php

return [
    'url' => rtrim((string) env('SSO_URL', 'https://verval-two.vercel.app'), '/'),
    'client_id' => env('SSO_CLIENT_ID', 'sinergo-modul-sidang'),
    'client_secret' => env('SSO_CLIENT_SECRET'),
    'redirect_uri' => env('SSO_REDIRECT_URI'),
    'post_logout_uri' => env('SSO_POST_LOGOUT_URI'),
    'jwks_cache_ttl' => (int) env('SSO_JWKS_CACHE_TTL', 300),
];
