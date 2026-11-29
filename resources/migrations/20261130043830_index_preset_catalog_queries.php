<?php

declare(strict_types=1);

namespace Database\Migrations;

use Phinx\Migration\AbstractMigration;

final class IndexPresetCatalogQueries extends AbstractMigration
{
    public function change(): void
    {
        $this->table('presets')
            ->addIndex('total_price', ['name' => 'idx_presets_total_price'])
            ->addIndex('product_count', ['name' => 'idx_presets_product_count'])
            ->addIndex(['status', 'total_price'], ['name' => 'idx_presets_status_total_price'])
            ->addIndex(['status', 'product_count'], ['name' => 'idx_presets_status_product_count'])
            ->update();
    }
}
