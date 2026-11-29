<?php

declare(strict_types=1);

namespace Database\Migrations;

use Phinx\Migration\AbstractMigration;

final class CreateProducts extends AbstractMigration
{
    public function change(): void
    {
        $this->table('products', [
            'signed'    => false,
            'engine'    => 'InnoDB',
            'collation' => 'utf8mb4_0900_ai_ci',
        ])
            ->addColumn('name', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('price', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('preset_id', 'integer', ['signed' => false, 'null' => true])
            ->addForeignKey('preset_id', 'presets', 'id')
            ->create();
    }
}
