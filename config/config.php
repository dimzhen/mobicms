<?php

declare(strict_types=1);

$env = static function (string $name, string $default): string {
    $value = getenv($name);

    return $value === false || $value === '' ? $default : $value;
};

$configGlobal = [
    // Common settings
    'debug'     => getenv('BLOOM_DEBUG') === '1',
    'log_file'  => 'storage/log/app.log',

    'database' => [
        'host'   => $env('BLOOM_DB_HOST', 'mysql'),
        'port'   => $env('BLOOM_DB_PORT', '3306'),
        'dbname' => $env('BLOOM_DB_NAME', 'mobicms'),
        'user'   => $env('BLOOM_DB_USER', 'root'),
        'pass'   => (string) getenv('BLOOM_DB_PASSWORD'),
    ],

    // Session
    'session'   => [
        'cookie_name'       => 'SESSID',
        'cookie_domain'     => null,
        'cookie_path'       => '/',
        'cookie_secure'     => getenv('BLOOM_COOKIE_SECURE') !== '0',
        'cookie_http_only'  => true,
        'lifetime'          => 10800,
        'gc_timestamp_file' => 'storage/cache/session_gc.timestamp',
        'gc_period'         => 3600,
    ],

    // General templates settings
    'templates' => [
        'paths' => [
            'app'     => ['system/templates/app'],
            'error'   => ['system/templates/error'],
            'layouts' => ['system/templates/layouts'],
        ],
    ],
];

/** @var array<array-key, mixed> $configLocal */
$configLocal = file_exists(__DIR__ . '/config.local.php') ? require_once __DIR__ . '/config.local.php' : [];

return array_merge($configGlobal, $configLocal);
