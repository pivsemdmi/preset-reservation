<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use Phalcon\Http\ResponseInterface;

final class IndexController extends AbstractApiController
{
    public function notFoundAction(): ResponseInterface
    {
        return $this->notFound();
    }
}
