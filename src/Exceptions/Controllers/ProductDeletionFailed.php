<?php

declare(strict_types=1);

namespace App\Exceptions\Controllers;

final class ProductDeletionFailed extends \RuntimeException
{
    public static function deleteFailed(): self
    {
        return new self('Could not delete product.');
    }
}
