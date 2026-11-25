<?php

declare(strict_types=1);

use Phalcon\CodeQuality\PhpCsFixer\ConfigFactory;

$root = dirname(__DIR__);

return ConfigFactory::create(
    [
        $root . '/db',
        $root . '/public',
        $root . '/src',
        $root . '/tests',
    ],
    $root . '/tests/_output/.php-cs-fixer.cache'
);
