<?php

declare(strict_types=1);

namespace Tests;

use Phalcon\Talon\PHPUnit\AbstractUnitTestCase;

final class ExampleTest extends AbstractUnitTestCase
{
    public function testBasicTest(): void
    {
        $this->assertSame(4, 2 + 2);
    }
}
