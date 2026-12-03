<?php

declare(strict_types=1);

namespace App\Input\Controllers\Api;

use CuyZ\Valinor\Mapper\Configurator\MapFromKey;

final readonly class PresetsAddProductInput
{
    /**
     * @param positive-int $productId
     */
    public function __construct(
        #[MapFromKey('product_id')]
        public int $productId,
    ) {
    }
}
