<?php

declare(strict_types=1);

namespace App\Exceptions\Controllers;

final class ProductUpdateFailed extends \RuntimeException
{
    public static function updateFailed(): self
    {
        return new self('Could not update product.');
    }
}
