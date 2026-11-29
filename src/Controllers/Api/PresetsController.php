<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Models\Presets;
use Phalcon\Http\ResponseInterface;

final class PresetsController extends BaseApiController
{
    public function indexAction(): ResponseInterface
    {
        $presets = Presets::find([
            'columns' => [
                'id',
                'name',
                'status',
                'product_count',
                'total_price',
                'price',
            ],
            'order'   => 'id ASC',
        ])->toArray();

        return $this->ok(['data' => $presets]);
    }
}
