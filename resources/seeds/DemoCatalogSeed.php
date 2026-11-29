<?php

declare(strict_types=1);

namespace Database\Seeds;

use Phinx\Seed\AbstractSeed;

final class DemoCatalogSeed extends AbstractSeed
{
    public function run(): void
    {
        $catalog = [
            ['Everyday Set', 'available', 2, 10000, 12000],
            ['Coffee Pair', 'available', 2, 7000, 6500],
            ['Desk Bundle', 'available', 3, 19000, 18000],
            ['Travel Kit', 'reserved', 2, 22000, 24000],
            ['Reading Set', 'reserved', 1, 8500, 9000],
            ['Garden Pack', 'available', 2, 7000, 15000],
            ['Painting Pack', 'available', 3, 15500, 21000],
            ['Baking Set', 'reserved', 2, 5800, 11000],
            ['Camping Kit', 'available', 3, 13000, 32000],
            ['Tea Set', 'available', 2, 8500, 14000],
            ['Fitness Pack', 'reserved', 2, 15500, 27000],
            ['Photo Kit', 'available', 3, 30000, 45000],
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
