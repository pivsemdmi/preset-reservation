<?php

declare(strict_types=1);

namespace Tests\Traits;

use App\Application;
use Phalcon\Mvc\Application as MvcApplication;

trait ApplicationFactoryTrait
{
    /**
     * @return callable(): MvcApplication
     */
    protected function appFactory(): callable
    {
        return static function (): MvcApplication {
            $root = dirname(__DIR__, 2);

            return new Application($root)->getApplication();
        };
    }
}
