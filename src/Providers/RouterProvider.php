<?php

declare(strict_types=1);

namespace App\Providers;

use Phalcon\Di\DiInterface;
use Phalcon\Di\ServiceProviderInterface;
use Phalcon\Mvc\Router;
use Phalcon\Mvc\Router\Group;

final class RouterProvider implements ServiceProviderInterface
{
    public const string API_NAMESPACE = 'App\\Controllers\\Api';

    public const string WEB_NAMESPACE = 'App\\Controllers';

    #[\Override]
    public function register(DiInterface $di): void
    {
        // Not a static closure: the container binds each closure to itself,
        // and a static closure gives a warning there.
        $di->setShared('router', function (): Router {
            $router = new Router(false);
            $router->notFound([
                'namespace'  => RouterProvider::WEB_NAMESPACE,
                'controller' => 'index',
                'action'     => 'notFound',
            ]);

            $web = new Group([
                'namespace' => RouterProvider::WEB_NAMESPACE,
            ]);
            self::registerWebRoutes($web);
            $router->mount($web);

            $api = new Group([
                'namespace' => RouterProvider::API_NAMESPACE,
            ]);
            $api->setPrefix('/api');
            self::registerApiRoutes($api);
            $router->mount($api);

            return $router;
        });
    }

    private static function registerApiRoutes(Group $api): void
    {
        $api->add('/:params', [
            'controller' => 'index',
            'action'     => 'notFound',
        ]);

        $presetPath = '/presets';
        $api->add($presetPath, [
            'controller' => 'index',
            'action'     => 'methodNotAllowed',
            'allow'      => 'GET, POST',
        ]);
        $api->addGet($presetPath, [
            'controller' => 'presets',
            'action'     => 'index',
        ]);
        $api->addPost($presetPath, [
            'controller' => 'presets',
            'action'     => 'create',
        ]);

        $presetDetailPath = $presetPath . '/{id:[1-9][0-9]*}';
        $api->add($presetDetailPath, [
            'controller' => 'index',
            'action'     => 'methodNotAllowed',
            'allow'      => 'GET, PATCH, DELETE',
        ]);
        $api->addGet($presetDetailPath, [
            'controller' => 'presets',
            'action'     => 'show',
        ]);
        $api->addDelete($presetDetailPath, [
            'controller' => 'presets',
            'action'     => 'delete',
        ]);
        $api->addPatch($presetDetailPath, [
            'controller' => 'presets',
            'action'     => 'update',
        ]);

        $presetReservePath = $presetDetailPath . '/reserve';
        $api->add($presetReservePath, [
            'controller' => 'index',
            'action'     => 'methodNotAllowed',
            'allow'      => 'POST',
        ]);
        $api->addPost($presetReservePath, [
            'controller' => 'presets',
            'action'     => 'reserve',
        ]);

        $presetProductsPath = $presetDetailPath . '/products';
        $api->add($presetProductsPath, [
            'controller' => 'index',
            'action'     => 'methodNotAllowed',
            'allow'      => 'POST',
        ]);
        $api->addPost($presetProductsPath, [
            'controller' => 'presets',
            'action'     => 'addProduct',
        ]);

        $presetProductPath = $presetProductsPath . '/{productId:[1-9][0-9]*}';
        $api->add($presetProductPath, [
            'controller' => 'index',
            'action'     => 'methodNotAllowed',
            'allow'      => 'DELETE',
        ]);
        $api->addDelete($presetProductPath, [
            'controller' => 'presets',
            'action'     => 'removeProduct',
        ]);

        $productPath = '/products';
        $api->add($productPath, [
            'controller' => 'index',
            'action'     => 'methodNotAllowed',
            'allow'      => 'GET, POST',
        ]);
        $api->addGet($productPath, [
            'controller' => 'products',
            'action'     => 'index',
        ]);
        $api->addPost($productPath, [
            'controller' => 'products',
            'action'     => 'create',
        ]);

        $productDetailPath = $productPath . '/{id:[1-9][0-9]*}';
        $api->add($productDetailPath, [
            'controller' => 'index',
            'action'     => 'methodNotAllowed',
            'allow'      => 'PATCH, DELETE',
        ]);
        $api->addDelete($productDetailPath, [
            'controller' => 'products',
            'action'     => 'delete',
        ]);
        $api->addPatch($productDetailPath, [
            'controller' => 'products',
            'action'     => 'update',
        ]);
    }

    private static function registerWebRoutes(Group $web): void
    {
        $web->addGet('/', [
            'controller' => 'index',
            'action'     => 'index',
        ]);

        $web->addGet('/products', [
            'controller' => 'index',
            'action'     => 'products',
        ]);
    }
}
