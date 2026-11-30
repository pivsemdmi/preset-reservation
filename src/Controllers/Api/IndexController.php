<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use Phalcon\Http\ResponseInterface;

final class IndexController extends AbstractApiController
{
    public function internalErrorAction(): ResponseInterface
    {
        return $this->internalError();
    }

    public function methodNotAllowedAction(string $allow): ResponseInterface
    {
        return $this->methodNotAllowed($allow);
    }

    public function notFoundAction(): ResponseInterface
    {
        return $this->notFound();
    }
}
