<?php

declare(strict_types=1);

namespace App\Providers;

use Phalcon\Di\DiInterface;
use Phalcon\Di\ServiceProviderInterface;
use Phalcon\Mvc\Router;

final class RouterProvider implements ServiceProviderInterface
{
    #[\Override]
    public function register(DiInterface $di): void
    {
        // Not a static closure: the container binds each closure to itself,
        // and a static closure gives a warning there.
        $di->setShared('router', function (): Router {
            $router = new Router(false);
            $router->addGet('/', ['controller' => 'index', 'action' => 'index']);
            $router->addGet('/api/presets', [
                'namespace'  => 'App\\Controllers\\Api',
                'controller' => 'presets',
                'action'     => 'index',
            ]);
            $router->notFound(['controller' => 'index', 'action' => 'notFound']);

            return $router;
        });
    }
}
