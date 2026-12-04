<?php

declare(strict_types=1);

namespace App\Output\Controllers\Api;

use App\Models\Presets;

/**
 * @phpstan-type PresetData array{
 *     id:             positive-int,
 *     name:           string,
 *     status:         string,
 *     product_count:  int<0, max>,
 *     total_price:    int<0, max>,
 *     price:          int<0, max>,
 * }
 *
 * @implements OutputInterface<PresetData>
 */
final readonly class PresetOutput implements OutputInterface
{
    /**
     * @param positive-int $id
     * @param int<0, max>  $productCount
     * @param int<0, max>  $totalPrice
     * @param int<0, max>  $price
     */
    private function __construct(
        private int $id,
        private string $name,
        private string $status,
        private int $productCount,
        private int $totalPrice,
        private int $price,
    ) {
    }

    public static function fromModel(Presets $preset): self
    {
        return new self(
            id: $preset->id ?? throw new \LogicException('Expected a preset ID.'),
            name: $preset->name ?? throw new \LogicException('Expected a preset name.'),
            status: $preset->status ?? throw new \LogicException('Expected a preset status.'),
            productCount: $preset->product_count ?? throw new \LogicException(
                'Expected a preset product count.',
            ),
            totalPrice: $preset->total_price ?? throw new \LogicException(
                'Expected a preset total price.',
            ),
            price: $preset->price ?? throw new \LogicException('Expected a preset price.'),
        );
    }

    /**
     * @return PresetData
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'status'        => $this->status,
            'product_count' => $this->productCount,
            'total_price'   => $this->totalPrice,
            'price'         => $this->price,
        ];
    }
}
