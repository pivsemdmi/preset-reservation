<?php

declare(strict_types=1);

namespace Tests\Traits;

use App\AppFront;
use Phalcon\Mvc\Application;

trait ApplicationFactoryTrait
{
    /**
     * @return callable(): Application
     */
    protected function appFactory(): callable
    {
        return static function (): Application {
            $root = dirname(__DIR__, 2);

            return new Application(new AppFront($root)->boot());
        };
    }
}
