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
            ['Everyday Set', 'available', 2, 10_000, 12_000],
            ['Coffee Pair', 'available', 2, 7_000, 6_500],
            ['Desk Bundle', 'available', 3, 19_000, 18_000],
            ['Travel Kit', 'reserved', 2, 22_000, 24_000],
            ['Reading Set', 'reserved', 1, 8_500, 9_000],
            ['Garden Pack', 'available', 2, 7_000, 15_000],
            ['Painting Pack', 'available', 3, 15_500, 21_000],
            ['Baking Set', 'reserved', 2, 5_800, 11_000],
            ['Camping Kit', 'available', 3, 13_000, 32_000],
            ['Tea Set', 'available', 2, 8_500, 14_000],
            ['Fitness Pack', 'reserved', 2, 15_500, 27_000],
            ['Photo Kit', 'available', 3, 30_000, 45_000],
        ];

        $presets  = [];
        $presetId = 0;

        foreach ($catalog as [$name, $status, $productCount, $totalPrice, $price]) {
            $presetId++;
            $presets[] = [
                'id'            => $presetId,
                'name'          => $name,
                'status'        => $status,
                'product_count' => $productCount,
                'total_price'   => $totalPrice,
                'price'         => $price,
            ];
        }

        $this->table('presets')->insert($presets)->saveData();
        $this->getOutput()->writeln('Demo catalog seeded.');
    }
}
