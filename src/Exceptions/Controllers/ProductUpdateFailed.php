<?php

declare(strict_types=1);

namespace App\Exceptions\Controllers;

final class ProductUpdateFailed extends \RuntimeException
{
    public static function totalUpdateFailed(): self
    {
        return new self('Could not update preset total after changing product price.');
    }

    public static function updateFailed(): self
    {
        return new self('Could not update product.');
    }
}
