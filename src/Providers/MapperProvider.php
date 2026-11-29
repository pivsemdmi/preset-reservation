<?php

declare(strict_types=1);

namespace App\Providers;

use CuyZ\Valinor\Cache\FileSystemCache;
use CuyZ\Valinor\Cache\FileWatchingCache;
use CuyZ\Valinor\Mapper\TreeMapper;
use CuyZ\Valinor\MapperBuilder;
use Phalcon\Di\DiInterface;
use Phalcon\Di\ServiceProviderInterface;

final readonly class MapperProvider implements ServiceProviderInterface
{
    public function __construct(
        private string $projectRoot,
    ) {
    }

    #[\Override]
    public function register(DiInterface $di): void
    {
        $cacheDir = $this->projectRoot . '/var/cache/valinor';

        $di->setShared('mapper', function () use ($cacheDir): TreeMapper {
            $cache = new FileSystemCache($cacheDir);

            // For development environment
            $cache = new FileWatchingCache($cache);

            return new MapperBuilder()
                ->withCache($cache)
                ->mapper();
        });
    }
}
