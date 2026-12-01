<?php

declare(strict_types=1);

namespace App\Exceptions\Controllers;

final class ProductNotFound extends \RuntimeException
{
    /**
     * @param positive-int $id
     */
    public static function byId(int $id): self
    {
        return new self("Product {$id} was not found.");
    }
}
