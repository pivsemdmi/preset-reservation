<?php

declare(strict_types=1);

$connection = [
    'adapter' => 'mysql',
    'charset' => 'utf8mb4',
];

$configKeys = [
    'name' => 'DB_NAME',
    'host' => 'DB_HOST',
    'port' => 'DB_PORT',
    'user' => 'DB_USERNAME',
    'pass' => 'DB_PASSWORD',
];

foreach ($configKeys as $key => $variable) {
    $value = getenv($variable);

    if ($value === false || $value === '') {
        throw new RuntimeException("Set $variable before you run Phinx.");
    }

    $connection[$key] = $value;
}

$testConnection = array_replace($connection, [
    'name' => 'testing',
]);

if ($connection['name'] === $testConnection['name']) {
    throw new RuntimeException("'testing' is reserved for tests.");
}

$root = dirname(__DIR__);

return [
    'paths' => [
        'migrations' => [
            'Database\\Migrations' => $root . '/resources/migrations',
        ],
        'seeds' => [
            'Database\\Seeds' => $root . '/resources/seeds',
        ],
    ],
    'environments' => [
        'default_migration_table' => 'phinxlog',
        'default_environment' => 'mysql',
        'mysql' => $connection,
        'mysql_test' => $testConnection,
    ],
];
