<?php

declare(strict_types=1);

namespace App\Models;

use App\Exceptions\Models\PresetProductsReleaseFailed;
use App\Exceptions\Models\ProductAlreadyAssigned;
use App\Exceptions\Models\ProductCreationFailed;
use App\Exceptions\Models\ProductDeletionFailed;
use App\Exceptions\Models\ProductNotFound;
use App\Exceptions\Models\ProductPresetMismatch;
use App\Exceptions\Models\ProductUpdateFailed;
use Phalcon\Db\Adapter\AdapterInterface;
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
     * @param int<0, max>|null $price
     */
    public function applyUpdate(
        ?string $name,
        ?int $price,
    ): void {
        $this->name  = $name ?? $this->name;
        $this->price = $price ?? $this->price;
    }

    /**
     * @phpstan-assert null $this->preset_id
     * @throws ProductAlreadyAssigned
     */
    public function assertFree(): void
    {
        if (!$this->isFree()) {
            throw new ProductAlreadyAssigned();
        }
    }

    /**
     * @param  positive-int          $presetId
     * @throws ProductPresetMismatch
     */
    public function assertPresetId(int $presetId): void
    {
        if (!$this->hasPresetId($presetId)) {
            throw new ProductPresetMismatch();
        }
    }

    /**
     * @param  positive-int           $presetId
     * @throws ProductAlreadyAssigned
     */
    public function assignToPreset(int $presetId): void
    {
        $this->assertFree();

        $this->preset_id = $presetId;
    }

    /**
     * @phpstan-assert positive-int $this->id
     * @throws ProductCreationFailed
     */
    public function createOrFail(): void
    {
        if (!$this->create()) {
            throw ProductCreationFailed::createFailed();
        }

        if ($this->id === null) {
            throw new \LogicException('Expected an ID for the created product.');
        }
    }

    /**
     * @throws ProductDeletionFailed
     */
    public function deleteOrFail(): void
    {
        if (!$this->delete()) {
            throw ProductDeletionFailed::deleteFailed();
        }
    }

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

    /**
     * @param positive-int $presetId
     */
    public function hasPresetId(int $presetId): bool
    {
        return $this->preset_id === $presetId;
    }

    public function hasUpdatedPrice(): bool
    {
        return $this->hasUpdated('price');
    }

    public function initialize(): void
    {
        $this->belongsTo('preset_id', Presets::class, 'id', ['alias' => 'preset']);
    }

    /**
     * @phpstan-assert-if-true null $this->preset_id
     */
    public function isFree(): bool
    {
        return $this->preset_id === null;
    }

    /**
     * @param int<0, max> $price
     */
    public static function newFreeProduct(string $name, int $price): self
    {
        $product = new self();

        $product->name      = $name;
        $product->price     = $price;
        $product->preset_id = null;

        return $product;
    }

    /**
     * @param  positive-int                $presetId
     * @throws PresetProductsReleaseFailed
     */
    public static function releaseByPresetId(AdapterInterface $db, int $presetId): void
    {
        $released = $db->execute(
            'UPDATE products SET preset_id = NULL WHERE preset_id = ?',
            [$presetId],
        );

        if (!$released) {
            throw PresetProductsReleaseFailed::forPreset($presetId);
        }
    }

    public function releaseFromPreset(): void
    {
        $this->preset_id = null;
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

    /**
     * @throws ProductUpdateFailed
     */
    public function updateOrFail(): void
    {
        if (!$this->update()) {
            throw ProductUpdateFailed::updateFailed();
        }
    }
}
