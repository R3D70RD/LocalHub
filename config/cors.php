<?php

/**
 * Origines autorisées pour les appels navigateur à `/api/v1`.
 *
 * Les clients Android à jeton Bearer ne sont pas concernés par CORS. En
 * production, renseigner `CORS_ALLOWED_ORIGINS` avec les domaines exacts
 * (séparés par des virgules) plutôt que de laisser une valeur ouverte.
 */
$origines = env('CORS_ALLOWED_ORIGINS');

$origines = $origines === null || $origines === ''
    ? ['http://localhost', 'http://localhost:8080', 'http://127.0.0.1:8080']
    : array_values(array_filter(array_map('trim', explode(',', (string) $origines))));

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => $origines,

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        'Accept',
        'Authorization',
        'Content-Type',
        'Idempotency-Key',
        'X-Requested-With',
        'X-XSRF-TOKEN',
    ],

    'exposed_headers' => ['Idempotent-Replayed'],

    'max_age' => 3600,

    'supports_credentials' => false,

];
