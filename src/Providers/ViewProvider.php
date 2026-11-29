<?php

declare(strict_types=1);

namespace App\Providers;

use Phalcon\Di\DiInterface;
use Phalcon\Di\ServiceProviderInterface;
use Phalcon\Mvc\View;
use Phalcon\Mvc\View\Engine\Volt;

final readonly class ViewProvider implements ServiceProviderInterface
{
    public function __construct(
        private string $projectRoot,
    ) {
    }

    #[\Override]
    public function register(DiInterface $di): void
    {
        $viewsDir = $this->projectRoot . '/themes/default/';
        $cacheDir = $this->projectRoot . '/var/cache/volt/';

        // Phalcon binds both factories to the container.
        $di->setShared('view', function () use ($di, $viewsDir, $cacheDir): View {
            $view = new View();
            $view->setViewsDir($viewsDir);
            $view->registerEngines([
                '.volt' => function (View $view) use ($di, $cacheDir): Volt {
                    $volt = new Volt($view, $di);
                    $volt->setOptions(['path' => $cacheDir, 'separator' => '_']);

                    return $volt;
                },
            ]);

            return $view;
        });
    }
}
