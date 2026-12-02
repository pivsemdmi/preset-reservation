<?php

declare(strict_types=1);

namespace App\Exceptions\Models;

final class ProductCreationFailed extends \RuntimeException
{
    public static function createFailed(): self
    {
        return new self('Could not create product.');
    }
}
