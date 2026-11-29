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
        $this->assertResponseContentContains('<h1>Preset catalog</h1>');
        $this->assertResponseContentContains(
            '<script src="/assets/vue.global.prod.js" defer></script>',
        );
        $this->assertResponseContentContains('<script src="/assets/home.js" defer></script>');
    }

    public function testNotFoundAction(): void
    {
        $this->dispatch('/not-found-666');
        $this->assertResponseCode(404);
    }
}
