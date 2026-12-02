<?php

declare(strict_types=1);

namespace App;

use App\Providers\AuthenticationProvider;
use App\Providers\DbProvider;
use App\Providers\DispatcherProvider;
use App\Providers\MapperProvider;
use App\Providers\RouterProvider;
use App\Providers\UrlProvider;
use App\Providers\ViewProvider;
use Phalcon\Di\DiInterface;
use Phalcon\Di\FactoryDefault;
use Phalcon\Di\ServiceProviderInterface;
use Phalcon\Http\ResponseInterface;
use Phalcon\Mvc\Application as MvcApplication;
use Phalcon\Mvc\Model;

final readonly class Application
{
    private MvcApplication $app;

    private DiInterface $di;

    public function __construct(
        private string $projectRoot,
    ) {
        Model::setup(['castLastInsertIdToInt' => true]);

        $this->di  = new FactoryDefault();
        $this->app = new MvcApplication($this->di);

        $this->registerProviders();
    }

    public function getApplication(): MvcApplication
    {
        return $this->app;
    }

    public function run(): int
    {
        $uri      = self::getRequestUri();
        $response = $this->app->handle($uri);

        if ($response instanceof ResponseInterface) {
            $response->send();
        }

        return 0;
    }

    private static function getRequestUri(): string
    {
        if (!array_key_exists('REQUEST_URI', $_SERVER)) {
            throw new \RuntimeException('REQUEST_URI is missing from $_SERVER');
        }

        $uri = $_SERVER['REQUEST_URI'];

        if (!is_string($uri) || $uri === '') {
            throw new \RuntimeException('REQUEST_URI must be a non-empty string');
        }

        return $uri;
    }

    /**
     * @return list<ServiceProviderInterface>
     */
    private function providers(): array
    {
        return [
            new AuthenticationProvider(),
            new DbProvider(),
            new DispatcherProvider(),
            new MapperProvider($this->projectRoot),
            new RouterProvider(),
            new UrlProvider(),
            new ViewProvider($this->projectRoot),
        ];
    }

    private function registerProviders(): void
    {
        foreach ($this->providers() as $provider) {
            $this->di->register($provider);
        }
    }
}
