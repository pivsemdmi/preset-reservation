<?php

declare(strict_types=1);

use Phalcon\Talon\Settings;
use Phalcon\Talon\Talon;

require dirname(__DIR__) . '/vendor/autoload.php';

Talon::boot(Settings::fromEnv());
