<?php
// Central configuration. Override any DB value with environment variables.
// XAMPP/WAMP defaults: user "root", empty password.
$env = static fn(string $k, string $d): string => getenv($k) !== false ? (string) getenv($k) : $d;

return [
    'db' => [
        'host' => $env('DB_HOST', '127.0.0.1'),
        'port' => $env('DB_PORT', '3306'),
        'name' => $env('DB_NAME', 'football_sim'),
        'user' => $env('DB_USER', 'root'),
        'pass' => $env('DB_PASS', ''),
    ],
    'timezone'       => 'Africa/Kigali',
    'points_correct' => 3,          // points for a correct predicted outcome
    'debug'          => $env('APP_DEBUG', '0') === '1',
];
