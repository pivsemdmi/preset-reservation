<?php

declare(strict_types=1);

namespace App\Input\Controllers\Api;

use App\Input\Converter\MapQueryInteger;
use CuyZ\Valinor\Mapper\Configurator\MapFromKey;

final readonly class PresetsIndexInput
{
    /**
     * @param positive-int                       $page
     * @param int<1, 10>                         $perPage
     * @param 'available'|'reserved'|null        $status
     * @param 'id'|'product_count'|'total_price' $sort
     * @param 'asc'|'desc'                       $direction
     */
    public function __construct(
        #[MapQueryInteger]
        public int $page = 1,
        #[MapFromKey('per_page')]
        #[MapQueryInteger]
        public int $perPage = 10,
        public ?string $status = null,
        public string $sort = 'id',
        public string $direction = 'asc',
    ) {
    }
}
