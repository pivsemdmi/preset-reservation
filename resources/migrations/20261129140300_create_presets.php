<?php

declare(strict_types=1);

namespace Database\Migrations;

use Phinx\Migration\AbstractMigration;

final class CreatePresets extends AbstractMigration
{
    public function change(): void
    {
        $this->table('presets', [
            'signed'    => false,
            'engine'    => 'InnoDB',
            'collation' => 'utf8mb4_0900_ai_ci',
        ])
            ->addColumn('name', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('price', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('total_price', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('product_count', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('status', 'string', ['limit' => 255, 'null' => false])
            ->create();
    }
}
