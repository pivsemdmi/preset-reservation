<?php

declare(strict_types=1);

namespace App\Providers;

use App\Plugins\ErrorPlugin;
use Phalcon\Di\DiInterface;
use Phalcon\Di\ServiceProviderInterface;
use Phalcon\Events\Manager;
use Phalcon\Mvc\Dispatcher;

final class DispatcherProvider implements ServiceProviderInterface
{
    #[\Override]
    public function register(DiInterface $di): void
    {
        // Not a static closure: the container binds each closure to itself,
        // and a static closure gives a warning there.
        $di->setShared('dispatcher', function (): Dispatcher {
            $eventsManager = new Manager();
            $eventsManager->attach('dispatch:beforeException', new ErrorPlugin());

            $dispatcher = new Dispatcher();
            $dispatcher->setEventsManager($eventsManager);

            return $dispatcher;
        });
    }
}
