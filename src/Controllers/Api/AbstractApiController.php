<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\AbstractController;
use App\Exceptions\Controllers\InvalidRequestData;
use App\Output\Controllers\Api\OutputInterface;
use CuyZ\Valinor\Mapper\MappingError;
use Phalcon\Http\ResponseInterface;

abstract class AbstractApiController extends AbstractController
{
    protected function conflict(string $code): ResponseInterface
    {
        return $this->json(409, [
            'error' => ['code' => $code],
        ]);
    }

    /**
     * @param array<string, mixed>|OutputInterface<array<string, mixed>> $content
     */
    protected function created(array | OutputInterface $content): ResponseInterface
    {
        return $this->json(201, $content);
    }

    /**
     * @param array<string, mixed>|OutputInterface<array<string, mixed>> $content
     */
    protected function deleted(array | OutputInterface $content): ResponseInterface
    {
        return $this->json(200, $content);
    }

    protected function forbidden(): ResponseInterface
    {
        return $this->json(403, [
            'error' => ['code' => 'FORBIDDEN'],
        ]);
    }

    protected function internalError(): ResponseInterface
    {
        return $this->json(500, [
            'error' => ['code' => 'INTERNAL_ERROR'],
        ]);
    }

    protected function invalidRequestData(): ResponseInterface
    {
        return $this->json(422, [
            'error' => ['code' => 'INVALID_REQUEST_STRUCTURE'],
        ]);
    }

    /**
     * @template T of object
     * @param  class-string<T>    $signature
     * @return T
     * @throws InvalidRequestData
     * @throws MappingError
     */
    protected function mapInput(string $signature): object
    {
        $input = $this->request->isGet()
            ? $this->request->getQuery()
            : $this->request->getJsonRawBody(associative: true);

        if (!is_array($input)) {
            throw InvalidRequestData::unexpectedStructure();
        }

        return $this->mapper->map($signature, $input);
    }

    protected function mappingFailed(MappingError $error): ResponseInterface
    {
        /** @var array<string, list<string>> $errors */
        $errors = [];

        foreach ($error->messages()->errors() as $message) {
            $errors[$message->path()][] = (string) $message;
        }

        return $this->validationFailed($errors);
    }

    protected function methodNotAllowed(string $allow): ResponseInterface
    {
        $this->response->setHeader('Allow', $allow);

        return $this->json(405, [
            'error' => ['code' => 'METHOD_NOT_ALLOWED'],
        ]);
    }

    protected function notFound(): ResponseInterface
    {
        return $this->json(404, [
            'error' => ['code' => 'RESOURCE_NOT_FOUND'],
        ]);
    }

    /**
     * @param array<string, mixed>|OutputInterface<array<string, mixed>> $content
     */
    protected function ok(array | OutputInterface $content): ResponseInterface
    {
        return $this->json(200, $content);
    }

    protected function pageOutOfRange(): ResponseInterface
    {
        return $this->json(422, [
            'error' => ['code' => 'PAGE_OUT_OF_RANGE'],
        ]);
    }

    protected function unauthenticated(): ResponseInterface
    {
        $this->response->setHeader('WWW-Authenticate', 'Bearer');

        return $this->json(401, [
            'error' => ['code' => 'UNAUTHENTICATED'],
        ]);
    }

    /**
     * @param array<string, mixed>|OutputInterface<array<string, mixed>> $content
     */
    protected function updated(array | OutputInterface $content): ResponseInterface
    {
        return $this->json(200, $content);
    }

    /**
     * @param array<string, list<string>> $errors
     */
    protected function validationFailed(array $errors): ResponseInterface
    {
        return $this->json(422, [
            'error'  => ['code' => 'VALIDATION_FAILED'],
            'errors' => (object) $errors,
        ]);
    }

    /**
     * @param array<string, mixed>|OutputInterface<array<string, mixed>> $content
     */
    private function json(int $status, array | OutputInterface $content): ResponseInterface
    {
        if ($content instanceof OutputInterface) {
            $content = $content->toArray();
        }

        return $this->response->setStatusCode($status)
            ->setJsonContent($content)
            ->setContentType('application/json', 'utf-8');
    }
}
