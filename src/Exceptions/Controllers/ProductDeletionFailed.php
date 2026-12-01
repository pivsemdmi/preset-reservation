<?php

declare(strict_types=1);

namespace App\Exceptions\Controllers;

final class ProductDeletionFailed extends \RuntimeException
{
    public static function deleteFailed(): self
    {
        return new self('Could not delete product.');
    }

    public static function totalsUpdateFailed(): self
    {
        return new self('Could not update preset totals after deleting product.');
    }
}
