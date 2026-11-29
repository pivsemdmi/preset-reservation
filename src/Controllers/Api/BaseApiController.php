<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use Phalcon\Http\ResponseInterface;

abstract class BaseApiController extends BaseController
{
    /**
     * @param array<string, mixed> $content
     */
    protected function ok(array $content): ResponseInterface
    {
        return $this->json(200, $content);
    }

    /**
     * @param array<string, mixed> $content
     */
    private function json(int $status, array $content): ResponseInterface
    {
        return $this->response->setStatusCode($status)
            ->setJsonContent($content)
            ->setContentType('application/json', 'utf-8');
    }
}
