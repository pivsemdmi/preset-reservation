<?php

declare(strict_types=1);

namespace App\Providers;

use CuyZ\Valinor\Mapper\TreeMapper;
use CuyZ\Valinor\MapperBuilder;
use Phalcon\Di\DiInterface;
use Phalcon\Di\ServiceProviderInterface;

final readonly class MapperProvider implements ServiceProviderInterface
{
    public function register(DiInterface $di): void
    {
        $di->setShared('mapper', function (): TreeMapper {
            return new MapperBuilder()->mapper();
        });
    }
}
