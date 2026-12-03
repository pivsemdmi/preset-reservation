<?php

declare(strict_types=1);

namespace App\Input\Controllers\Api;

use App\Input\Converter\MapName;
use CuyZ\Valinor\Mapper\Configurator\MapFromKey;

final readonly class PresetsCreateInput
{
    /**
     * @param int<0, max>                  $price
     * @param non-empty-list<positive-int> $productIds
     */
    public function __construct(
        #[MapName]
        public string $name,
        public int $price,
        #[MapFromKey('product_ids')]
        public array $productIds,
    ) {
    }

    public function hasDuplicateProductIds(): bool
    {
        return count($this->productIds) !== count(array_unique($this->productIds));
    }
}
