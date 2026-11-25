<?php

declare(strict_types=1);

use App\AppFront;

$root = dirname(__DIR__);

require_once $root . '/vendor/autoload.php';

exit((new AppFront($root))->run());
