<?php

$databaseUrl = env('DATABASE_URL', '');
$parsedPath = $databaseUrl !== '' ? (string) parse_url($databaseUrl, PHP_URL_PATH) : '';
$realtimeDb = ltrim($parsedPath, '/') ?: 'neondb';

return [
    'branch' => env('NEON_BRANCH'),
    'branch_id' => env('NEON_BRANCH_ID'),
    'auth_base_url' => env('NEON_AUTH_BASE_URL'),
    'auth_jwks_url' => env('NEON_AUTH_JWKS_URL'),
    'realtime_url' => env('NEON_REALTIME_URL'),
    'realtime_secret' => env('NEON_REALTIME_SECRET'),
    'realtime_db' => env('NEON_REALTIME_DB', $realtimeDb),
];
