<?php

declare(strict_types=1);

use App\Application;

$root = dirname(__DIR__);

require_once $root . '/vendor/autoload.php';

exit(new Application($root)->run());
