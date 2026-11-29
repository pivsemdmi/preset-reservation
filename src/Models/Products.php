<?php

declare(strict_types=1);

namespace App\Models;

use Phalcon\Mvc\Model;

/**
 * @extends Model<Products>
 * @property int|null    $id
 * @property string|null $name
 * @property int|null    $price
 * @property int|null    $preset_id
 */
final class Products extends Model
{
}
