<?php

declare(strict_types=1);

namespace Database\Seeds;

use Phinx\Seed\AbstractSeed;

final class DemoCatalogSeed extends AbstractSeed
{
    #[\Override]
    public function run(): void
    {
        $catalog = [
            [
                'name'     => 'Everyday Set',
                'status'   => 'available',
                'price'    => 12_000,
                'products' => [
                    ['name' => 'Cotton Towel', 'price' => 6_000],
                    ['name' => 'Ceramic Mug', 'price' => 4_000],
                ],
            ],
            [
                'name'     => 'Coffee Pair',
                'status'   => 'available',
                'price'    => 6_500,
                'products' => [
                    ['name' => 'Coffee Beans', 'price' => 4_500],
                    ['name' => 'Hand Grinder', 'price' => 2_500],
                ],
            ],
            [
                'name'     => 'Desk Bundle',
                'status'   => 'available',
                'price'    => 18_000,
                'products' => [
                    ['name' => 'Desk Lamp', 'price' => 9_000],
                    ['name' => 'Notebook', 'price' => 4_500],
                    ['name' => 'Pen Set', 'price' => 5_500],
                ],
            ],
            [
                'name'     => 'Travel Kit',
                'status'   => 'reserved',
                'price'    => 24_000,
                'products' => [
                    ['name' => 'Carry-on Bag', 'price' => 15_000],
                    ['name' => 'Travel Bottle', 'price' => 7_000],
                ],
            ],
            [
                'name'     => 'Reading Set',
                'status'   => 'reserved',
                'price'    => 9_000,
                'products' => [
                    ['name' => 'Hardcover Novel', 'price' => 8_500],
                ],
            ],
            [
                'name'     => 'Garden Pack',
                'status'   => 'available',
                'price'    => 15_000,
                'products' => [
                    ['name' => 'Hand Trowel', 'price' => 3_500],
                    ['name' => 'Pruning Shears', 'price' => 3_500],
                ],
            ],
            [
                'name'     => 'Painting Pack',
                'status'   => 'available',
                'price'    => 21_000,
                'products' => [
                    ['name' => 'Canvas', 'price' => 5_000],
                    ['name' => 'Brush Set', 'price' => 6_500],
                    ['name' => 'Paint Tubes', 'price' => 4_000],
                ],
            ],
            [
                'name'     => 'Baking Set',
                'status'   => 'reserved',
                'price'    => 11_000,
                'products' => [
                    ['name' => 'Rolling Pin', 'price' => 2_800],
                    ['name' => 'Measuring Cups', 'price' => 3_000],
                ],
            ],
            [
                'name'     => 'Camping Kit',
                'status'   => 'available',
                'price'    => 32_000,
                'products' => [
                    ['name' => 'Tent', 'price' => 6_000],
                    ['name' => 'Sleeping Bag', 'price' => 4_000],
                    ['name' => 'Lantern', 'price' => 3_000],
                ],
            ],
            [
                'name'     => 'Tea Set',
                'status'   => 'available',
                'price'    => 14_000,
                'products' => [
                    ['name' => 'Ceramic Teapot', 'price' => 5_000],
                    ['name' => 'Tea Tin', 'price' => 3_500],
                ],
            ],
            [
                'name'     => 'Fitness Pack',
                'status'   => 'reserved',
                'price'    => 27_000,
                'products' => [
                    ['name' => 'Yoga Mat', 'price' => 8_500],
                    ['name' => 'Resistance Bands', 'price' => 7_000],
                ],
            ],
            [
                'name'     => 'Photo Kit',
                'status'   => 'available',
                'price'    => 45_000,
                'products' => [
                    ['name' => 'Tripod', 'price' => 12_000],
                    ['name' => 'Camera Bag', 'price' => 10_000],
                    ['name' => 'Memory Card', 'price' => 8_000],
                ],
            ],
        ];

        $presets  = [];
        $products = [];
        $presetId = 0;

        foreach ($catalog as $preset) {
            $presetId++;
            $presets[] = [
                'id'            => $presetId,
                'name'          => $preset['name'],
                'status'        => $preset['status'],
                'product_count' => count($preset['products']),
                'total_price'   => array_sum(array_column($preset['products'], 'price')),
                'price'         => $preset['price'],
            ];

            foreach ($preset['products'] as $product) {
                $products[] = [
                    'name'      => $product['name'],
                    'price'     => $product['price'],
                    'preset_id' => $presetId,
                ];
            }
        }

        $this->table('presets')->insert($presets)->saveData();
        $this->table('products')->insert($products)->saveData();
        $this->getOutput()->writeln('Demo catalog seeded.');
    }
}
