<?php

declare(strict_types=1);

namespace App\Exceptions\Controllers;

use RuntimeException;

final class InvalidRequestData extends RuntimeException
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function unexpectedStructure(): self
    {
        return new self('Expected an array of request data.');
    }
}
