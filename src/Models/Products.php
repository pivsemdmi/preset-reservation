<?php

declare(strict_types=1);

namespace App\Models;

use App\Exceptions\Models\ProductNotFound;
use Phalcon\Mvc\Model;

/**
 * @extends Model<Products>
 * @property positive-int|null $id
 * @property string|null       $name
 * @property int<0, max>|null  $price
 * @property positive-int|null $preset_id
 */
final class Products extends Model
{
    /**
     * @param positive-int $id
     */
    public static function findFirstById(int $id): ?self
    {
        $product = self::findFirst($id);

        return $product instanceof self ? $product : null;
    }

    /**
     * @param positive-int $id
     */
    public static function findFirstByIdForUpdate(int $id): ?self
    {
        $product = self::findFirst([
            'conditions' => 'id = :id:',
            'bind'       => ['id' => $id],
            'for_update' => true,
        ]);

        return $product instanceof self ? $product : null;
    }

    public function initialize(): void
    {
        $this->belongsTo('preset_id', Presets::class, 'id', ['alias' => 'preset']);
    }

    /**
     * @param  positive-int    $id
     * @throws ProductNotFound
     */
    public static function requireFirstById(int $id): self
    {
        return self::findFirstById($id) ?? throw ProductNotFound::byId($id);
    }

    /**
     * @param  positive-int    $id
     * @throws ProductNotFound
     */
    public static function requireFirstByIdForUpdate(int $id): self
    {
        return self::findFirstByIdForUpdate($id) ?? throw ProductNotFound::byId($id);
    }
}
