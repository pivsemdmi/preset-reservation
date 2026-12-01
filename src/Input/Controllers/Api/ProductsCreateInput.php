<?php

declare(strict_types=1);

namespace App\Input\Controllers\Api;

use App\Input\Converter\MapName;

final readonly class ProductsCreateInput
{
    /**
     * @param int<0, max> $price
     */
    public function __construct(
        #[MapName]
        public string $name,
        public int $price,
    ) {
    }
}
