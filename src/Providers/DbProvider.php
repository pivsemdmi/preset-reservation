<?php

declare(strict_types=1);

namespace App\Providers;

use Phalcon\Db\Adapter\Pdo\Mysql;
use Phalcon\Di\DiInterface;
use Phalcon\Di\ServiceProviderInterface;

final class DbProvider implements ServiceProviderInterface
{
    #[\Override]
    public function register(DiInterface $di): void
    {
        $config = [
            'host'     => getenv('DB_HOST'),
            'port'     => getenv('DB_PORT'),
            'dbname'   => getenv('DB_NAME'),
            'username' => getenv('DB_USERNAME'),
            'password' => getenv('DB_PASSWORD'),
            'charset'  => 'utf8mb4',
        ];

        // Not a static closure: the container binds each closure to itself,
        // and a static closure gives a warning there.
        $di->setShared('db', function () use ($config): Mysql {
            return new Mysql($config);
        });
    }
}
