<?php

declare(strict_types=1);

namespace App\Providers;

use App\Plugins\AuthenticationPlugin;
use Phalcon\Di\DiInterface;
use Phalcon\Di\ServiceProviderInterface;

final class AuthenticationProvider implements ServiceProviderInterface
{
    #[\Override]
    public function register(DiInterface $di): void
    {
        $di->setShared('authentication', function (): AuthenticationPlugin {
            $clientToken  = getenv('CLIENT_API_TOKEN');
            $managerToken = getenv('MANAGER_API_TOKEN');

            if ($clientToken === false || $clientToken === '') {
                throw new \RuntimeException('Set CLIENT_API_TOKEN.');
            }

            if ($managerToken === false || $managerToken === '') {
                throw new \RuntimeException('Set MANAGER_API_TOKEN.');
            }

            return new AuthenticationPlugin($clientToken, $managerToken);
        });
    }
}
