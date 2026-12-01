<?php

declare(strict_types=1);

namespace App\Models;

use Phalcon\Mvc\Model;

/**
 * @extends Model<Presets>
 * @property positive-int|null $id
 * @property string|null       $name
 * @property int|null          $price
 * @property int|null          $total_price
 * @property int|null          $product_count
 * @property string|null       $status
 */
final class Presets extends Model
{
    public function initialize(): void
    {
        $this->hasMany('id', Products::class, 'preset_id', ['alias' => 'products']);
    }
}
