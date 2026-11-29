<?php

declare(strict_types=1);

use Phalcon\CodeQuality\PhpCsFixer\ConfigFactory;

$root = dirname(__DIR__);

return ConfigFactory::create(
    [
        $root . '/public',
        $root . '/resources/migrations',
        $root . '/resources/seeds',
        $root . '/src',
        $root . '/tests',
    ],
    $root . '/tests/_output/.php-cs-fixer.cache'
);
