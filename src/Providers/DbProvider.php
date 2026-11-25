<?php

declare(strict_types=1);

namespace App\Providers;

use Phalcon\Db\Adapter\Pdo\Mysql;
use Phalcon\Di\DiInterface;
use Phalcon\Di\ServiceProviderInterface;

/**
 * The database. docker compose gives the values of .env to the app container.
 * PHP on the host does not read .env: there, the defaults apply, and they point
 * to the published port of the database container.
 */
final class DbProvider implements ServiceProviderInterface
{
    public function register(DiInterface $di): void
    {
        $config = [
            'host'     => self::env('DB_HOST', '127.0.0.1'),
            'port'     => self::env('DB_PORT', '3306'),
            'dbname'   => self::env('DB_NAME', 'preset_reservation'),
            'username' => self::env('DB_USERNAME', 'preset_reservation'),
            'password' => self::env('DB_PASSWORD', 'secret'),
            'charset'  => 'utf8mb4',
        ];

        // Not a static closure: the container binds each closure to itself,
        // and a static closure gives a warning there.
        $di->setShared('db', function () use ($config): Mysql {
            return new Mysql($config);
        });
    }

    /**
     * The real environment wins (the env_file of docker compose). $_ENV covers
     * a loader that does not call putenv(), such as phpdotenv.
     */
    private static function env(string $name, string $default): string
    {
        $value = getenv($name);

        if (false !== $value) {
            return $value;
        }

        return (string) ($_ENV[$name] ?? $default);
    }
}
