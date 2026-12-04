<?php

declare(strict_types=1);

namespace App\Models;

use App\Exceptions\Models\PresetCreationFailed;
use App\Exceptions\Models\PresetDeletionFailed;
use App\Exceptions\Models\PresetNotFound;
use App\Exceptions\Models\PresetProductTotalPriceUpdateFailed;
use App\Exceptions\Models\PresetProductTotalsUpdateFailed;
use App\Exceptions\Models\PresetRequiresProducts;
use App\Exceptions\Models\PresetReservationFailed;
use App\Exceptions\Models\PresetReserved;
use App\Exceptions\Models\PresetUpdateFailed;
use Phalcon\Db\Adapter\AdapterInterface;
use Phalcon\Mvc\Model;
use Phalcon\Mvc\Model\ResultsetInterface;

/**
 * @extends Model<Presets>
 * @property positive-int|null $id
 * @property string|null       $name
 * @property int<0, max>|null  $price
 * @property int<0, max>|null  $total_price
 * @property int<0, max>|null  $product_count
 * @property string|null       $status
 */
final class Presets extends Model
{
    public const string STATUS_AVAILABLE = 'available';

    public const string STATUS_RESERVED = 'reserved';

    /**
     * @param int<0, max>|null $price
     */
    public function applyUpdate(?string $name, ?int $price): void
    {
        $this->name  = $name ?? $this->name;
        $this->price = $price ?? $this->price;
    }

    /**
     * @throws PresetReserved
     */
    public function assertAvailable(): void
    {
        if ($this->isReserved()) {
            throw new PresetReserved();
        }
    }

    /**
     * @throws PresetRequiresProducts
     */
    public function assertCanRemoveProduct(): void
    {
        if ($this->hasOneProduct()) {
            throw new PresetRequiresProducts();
        }
    }

    /**
     * @phpstan-assert positive-int $this->id
     * @throws PresetCreationFailed
     */
    public function createOrFail(): void
    {
        if (!$this->create()) {
            throw PresetCreationFailed::createFailed();
        }

        if ($this->id === null) {
            throw new \LogicException('Expected an ID for the created preset.');
        }
    }

    /**
     * @throws PresetDeletionFailed
     */
    public function deleteOrFail(): void
    {
        if (!$this->delete()) {
            throw PresetDeletionFailed::deleteFailed();
        }
    }

    /**
     * @param positive-int $id
     */
    public static function findFirstById(int $id): ?self
    {
        $preset = self::findFirst($id);

        return $preset instanceof self ? $preset : null;
    }

    /**
     * @param positive-int $id
     */
    public static function findFirstByIdForUpdate(int $id): ?self
    {
        $preset = self::findFirst([
            'conditions' => 'id = :id:',
            'bind'       => ['id' => $id],
            'for_update' => true,
        ]);

        return $preset instanceof self ? $preset : null;
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function getRelatedProducts(array $parameters = []): ResultsetInterface
    {
        $products = $this->getRelated('products', $parameters);

        if (!$products instanceof ResultsetInterface) {
            throw new \LogicException('Expected the products relationship to return a result set.');
        }

        return $products;
    }

    public function hasOneProduct(): bool
    {
        return $this->product_count === 1;
    }

    public function initialize(): void
    {
        $this->hasMany('id', Products::class, 'preset_id', ['alias' => 'products']);
    }

    public function isReserved(): bool
    {
        return $this->status === self::STATUS_RESERVED;
    }

    /**
     * @param int<0, max> $price
     */
    public static function newAvailablePreset(string $name, int $price): self
    {
        $preset = new self();

        $preset->name          = $name;
        $preset->price         = $price;
        $preset->status        = self::STATUS_AVAILABLE;
        $preset->product_count = 0;
        $preset->total_price   = 0;

        return $preset;
    }

    /**
     * @param  positive-int   $id
     * @throws PresetNotFound
     */
    public static function requireFirstById(int $id): self
    {
        return self::findFirstById($id) ?? throw PresetNotFound::byId($id);
    }

    /**
     * @param  positive-int   $id
     * @throws PresetNotFound
     */
    public static function requireFirstByIdForUpdate(int $id): self
    {
        return self::findFirstByIdForUpdate($id) ?? throw PresetNotFound::byId($id);
    }

    /**
     * @param  positive-int            $presetId
     * @throws PresetNotFound
     * @throws PresetReservationFailed
     * @throws PresetReserved
     */
    public static function reserveById(AdapterInterface $db, int $presetId): void
    {
        $updated = $db->execute(
            'UPDATE presets SET status = ? WHERE id = ? AND status = ?',
            [self::STATUS_RESERVED, $presetId, self::STATUS_AVAILABLE],
        );

        if (!$updated) {
            throw PresetReservationFailed::reserveFailed();
        }

        if ($db->affectedRows() === 1) {
            return;
        }

        self::requireFirstById($presetId);

        throw new PresetReserved();
    }

    /**
     * @throws PresetUpdateFailed
     */
    public function updateOrFail(): void
    {
        if (!$this->update()) {
            throw PresetUpdateFailed::updateFailed();
        }
    }

    /**
     * @param  positive-int                    $presetId
     * @throws PresetProductTotalsUpdateFailed
     */
    public static function updateProductCountAndTotalPriceById(
        AdapterInterface $db,
        int $presetId,
    ): void {
        $updated = $db->execute(
            'UPDATE presets
             SET total_price = (SELECT SUM(price) FROM products WHERE preset_id = ?),
                 product_count = (SELECT COUNT(*) FROM products WHERE preset_id = ?)
             WHERE id = ?',
            [$presetId, $presetId, $presetId],
        );

        if (!$updated) {
            throw PresetProductTotalsUpdateFailed::forPreset($presetId);
        }
    }

    /**
     * @param  positive-int                        $presetId
     * @throws PresetProductTotalPriceUpdateFailed
     */
    public static function updateProductTotalPriceById(AdapterInterface $db, int $presetId): void
    {
        $updated = $db->execute(
            'UPDATE presets
             SET total_price = (SELECT SUM(price) FROM products WHERE preset_id = ?)
             WHERE id = ?',
            [$presetId, $presetId],
        );

        if (!$updated) {
            throw PresetProductTotalPriceUpdateFailed::forPreset($presetId);
        }
    }
}
