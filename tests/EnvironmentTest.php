<?php

declare(strict_types=1);

namespace Tests;

use Phalcon\Talon\PHPUnit\AbstractFunctionalTestCase;
use Tests\Traits\ApplicationFactoryTrait;

final class EnvironmentTest extends AbstractFunctionalTestCase
{
    use ApplicationFactoryTrait;

    public function testHomePageRenders(): void
    {
        $this->dispatch('/');
        $this->assertResponseContentContains('<h1>preset-reservation</h1>');
    }
}
