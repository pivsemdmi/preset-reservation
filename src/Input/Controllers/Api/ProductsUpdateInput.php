<?php

declare(strict_types=1);

namespace App\Input\Controllers\Api;

use App\Input\Converter\MapName;

final readonly class ProductsUpdateInput
{
    /**
     * @param int<0, max>|null $price
     */
    public function __construct(
        #[MapName]
        public ?string $name = null,
        public ?int $price = null,
    ) {
    }

    public function isEmpty(): bool
    {
        return $this->name === null
            && $this->price === null;
    }
}
