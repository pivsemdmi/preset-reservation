<?php

declare(strict_types=1);

namespace App\Exceptions\Models;

final class ProductUpdateFailed extends \RuntimeException
{
    public static function updateFailed(): self
    {
        return new self('Could not update product.');
    }
}
