<?php

declare(strict_types=1);

namespace App;

use App\Providers\DbProvider;
use App\Providers\DispatcherProvider;
use App\Providers\UrlProvider;
use App\Providers\ViewProvider;
use Phalcon\Di\DiInterface;
use Phalcon\Di\FactoryDefault;
use Phalcon\Di\ServiceProviderInterface;
use Phalcon\Http\ResponseInterface;
use Phalcon\Mvc\Application;

final class AppFront
{
    public function __construct(private readonly string $projectRoot)
    {
    }

    private static function getRequestUri(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? null;

        if (is_null($uri)) {
            return '/';
        }

        return (string) $uri;
    }

    public function boot(): DiInterface
    {
        $container = new FactoryDefault();

        foreach ($this->providers() as $provider) {
            $container->register($provider);
        }

        return $container;
    }

    public function run(): int
    {
        $uri      = self::getRequestUri();
        $response = (new Application($this->boot()))->handle($uri);

        if ($response instanceof ResponseInterface) {
            $response->send();
        }

        return 0;
    }

    /**
     * @return list<ServiceProviderInterface>
     */
    private function providers(): array
    {
        return [
            new DbProvider(),
            new DispatcherProvider(),
            new UrlProvider(),
            new ViewProvider($this->projectRoot . '/themes/default', $this->projectRoot . '/var/cache/volt'),
        ];
    }
}
