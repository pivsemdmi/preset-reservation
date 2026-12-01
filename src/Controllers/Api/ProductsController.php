<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Exceptions\Controllers\InvalidRequestData;
use App\Exceptions\Controllers\PageOutOfRange;
use App\Exceptions\Controllers\ProductDeletionFailed;
use App\Exceptions\Controllers\ProductMembershipChanged;
use App\Exceptions\Controllers\ProductNotFound;
use App\Exceptions\Controllers\ProductPresetReserved;
use App\Exceptions\Controllers\ProductUpdateFailed;
use App\Input\Controllers\Api\ProductsCreateInput;
use App\Input\Controllers\Api\ProductsIndexInput;
use App\Input\Controllers\Api\ProductsUpdateInput;
use App\Models\Presets;
use App\Models\Products;
use CuyZ\Valinor\Mapper\MappingError;
use Phalcon\Http\ResponseInterface;

final class ProductsController extends AbstractApiController
{
    public function createAction(): ResponseInterface
    {
        if (!$this->authentication->isAuthenticated()) {
            return $this->unauthenticated();
        }

        if (!$this->authentication->hasManagerRole()) {
            return $this->forbidden();
        }

        try {
            $input = $this->mapInput(ProductsCreateInput::class);
        } catch (InvalidRequestData) {
            return $this->invalidRequestData();
        } catch (MappingError $error) {
            return $this->mappingFailed($error);
        }

        $product        = new Products();
        $product->name  = $input->name;
        $product->price = $input->price;

        if (!$product->create()) {
            error_log((string) new \RuntimeException('Could not create product.'));

            return $this->internalError();
        }

        return $this->created(['data' => $this->getProductResponseData($product)]);
    }

    public function deleteAction(string $id): ResponseInterface
    {
        $productId = $this->filterModelId($id);

        if ($productId === false) {
            return $this->notFound();
        }

        if (!$this->authentication->isAuthenticated()) {
            return $this->unauthenticated();
        }

        if (!$this->authentication->hasManagerRole()) {
            return $this->forbidden();
        }

        try {
            $product = Products::findFirst([
                'conditions' => 'id = :id:',
                'bind'       => ['id' => $productId],
            ]);

            if (!$product instanceof Products) {
                throw ProductNotFound::byId($productId);
            }

            $presetId = $product->preset_id;

            return $this->transaction(
                fn (): ResponseInterface => $presetId === null
                    ? $this->deleteFreeProduct($productId)
                    : $this->deletePresetProduct($productId, $presetId),
            );
        } catch (ProductNotFound) {
            return $this->notFound();
        } catch (ProductMembershipChanged) {
            return $this->conflict('PRODUCT_MEMBERSHIP_CHANGED');
        } catch (ProductPresetReserved) {
            return $this->conflict('PRESET_IS_IMMUTABLE');
        } catch (ProductDeletionFailed $error) {
            error_log((string) $error);

            return $this->internalError();
        }
    }

    public function indexAction(): ResponseInterface
    {
        if (!$this->authentication->isAuthenticated()) {
            return $this->unauthenticated();
        }

        if (!$this->authentication->hasManagerRole()) {
            return $this->forbidden();
        }

        try {
            $query = $this->mapInput(ProductsIndexInput::class);
        } catch (InvalidRequestData) {
            return $this->invalidRequestData();
        } catch (MappingError $error) {
            return $this->mappingFailed($error);
        }

        try {
            $paginate = $this->paginateModel([
                'model'      => Products::class,
                'page'       => $query->page,
                'limit'      => $query->perPage,
                'parameters' => [
                    'columns' => ['id', 'name', 'price', 'preset_id'],
                    'order'   => 'id ASC',
                ],
            ]);
        } catch (PageOutOfRange) {
            return $this->pageOutOfRange();
        }

        return $this->ok([
            'data' => $this->extractPaginateItems($paginate),
            'meta' => [
                'page'        => $query->page,
                'per_page'    => $query->perPage,
                'total'       => $paginate->getTotalItems(),
                'total_pages' => $paginate->getLast(),
            ],
        ]);
    }

    public function updateAction(string $id): ResponseInterface
    {
        $productId = $this->filterModelId($id);

        if ($productId === false) {
            return $this->notFound();
        }

        if (!$this->authentication->isAuthenticated()) {
            return $this->unauthenticated();
        }

        if (!$this->authentication->hasManagerRole()) {
            return $this->forbidden();
        }

        try {
            $input = $this->mapInput(ProductsUpdateInput::class);
        } catch (InvalidRequestData) {
            return $this->invalidRequestData();
        } catch (MappingError $error) {
            return $this->mappingFailed($error);
        }

        if ($input->isEmpty()) {
            return $this->invalidRequestData();
        }

        try {
            $product = Products::findFirst([
                'conditions' => 'id = :id:',
                'bind'       => ['id' => $productId],
            ]);

            if (!$product instanceof Products) {
                throw ProductNotFound::byId($productId);
            }

            $presetId = $product->preset_id;

            return $this->transaction(
                fn (): ResponseInterface => $presetId === null
                    ? $this->updateFreeProduct($productId, $input)
                    : $this->updatePresetProduct($productId, $presetId, $input),
            );
        } catch (ProductNotFound) {
            return $this->notFound();
        } catch (ProductMembershipChanged) {
            return $this->conflict('PRODUCT_MEMBERSHIP_CHANGED');
        } catch (ProductPresetReserved) {
            return $this->conflict('PRESET_IS_IMMUTABLE');
        } catch (ProductUpdateFailed $error) {
            error_log((string) $error);

            return $this->internalError();
        }
    }

    /**
     * @param  positive-int             $id
     * @throws ProductDeletionFailed
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     */
    private function deleteFreeProduct(int $id): ResponseInterface
    {
        $product = $this->lockFreeProduct($id);

        if (!$product->delete()) {
            throw ProductDeletionFailed::deleteFailed();
        }

        return $this->deleted(['data' => ['id' => $product->id]]);
    }

    /**
     * @param  positive-int             $id
     * @param  positive-int             $presetId
     * @throws ProductDeletionFailed
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     * @throws ProductPresetReserved
     */
    private function deletePresetProduct(int $id, int $presetId): ResponseInterface
    {
        [$product, $preset] = $this->lockPresetProduct($id, $presetId);

        if ($preset->product_count === 1) {
            return $this->conflict('PRESET_REQUIRES_PRODUCTS');
        }

        if (!$product->delete()) {
            throw ProductDeletionFailed::deleteFailed();
        }

        $this->updatePresetProductTotals($presetId);

        return $this->deleted(['data' => ['id' => $product->id]]);
    }

    /**
     * @return array{
     *     id:        int,
     *     name:      string|null,
     *     price:     int|null,
     *     preset_id: int|null,
     * }
     */
    private function getProductResponseData(Products $product): array
    {
        return [
            'id'        => (int) $product->id,
            'name'      => $product->name,
            'price'     => $product->price,
            'preset_id' => $product->preset_id,
        ];
    }

    /**
     * @param  positive-int             $id
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     */
    private function lockFreeProduct(int $id): Products
    {
        $product = Products::findFirst([
            'conditions' => 'id = :id:',
            'bind'       => ['id' => $id],
            'for_update' => true,
        ]);

        if (!$product instanceof Products) {
            throw ProductNotFound::byId($id);
        }

        if ($product->preset_id !== null) {
            throw new ProductMembershipChanged();
        }

        return $product;
    }

    /**
     * @param  positive-int             $id
     * @param  positive-int             $presetId
     * @return array{Products, Presets}
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     * @throws ProductPresetReserved
     */
    private function lockPresetProduct(int $id, int $presetId): array
    {
        $preset = Presets::findFirst([
            'conditions' => 'id = :id:',
            'bind'       => ['id' => $presetId],
            'for_update' => true,
        ]);

        $product = Products::findFirst([
            'conditions' => 'id = :id:',
            'bind'       => ['id' => $id],
            'for_update' => true,
        ]);

        if (!$product instanceof Products) {
            throw ProductNotFound::byId($id);
        }

        if (
            !$preset instanceof Presets
            || $product->preset_id !== $presetId
        ) {
            throw new ProductMembershipChanged();
        }

        if ($preset->status === 'reserved') {
            throw new ProductPresetReserved();
        }

        return [$product, $preset];
    }

    /**
     * @throws ProductUpdateFailed
     */
    private function saveProductUpdate(Products $product, ProductsUpdateInput $input): void
    {
        $product->name  = $input->name ?? $product->name;
        $product->price = $input->price ?? $product->price;

        if (!$product->update()) {
            throw ProductUpdateFailed::updateFailed();
        }
    }

    /**
     * @param  positive-int             $id
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     * @throws ProductUpdateFailed
     */
    private function updateFreeProduct(
        int $id,
        ProductsUpdateInput $input,
    ): ResponseInterface {
        $product = $this->lockFreeProduct($id);

        $this->saveProductUpdate($product, $input);

        return $this->updated(['data' => $this->getProductResponseData($product)]);
    }

    /**
     * @param  positive-int             $id
     * @param  positive-int             $presetId
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     * @throws ProductPresetReserved
     * @throws ProductUpdateFailed
     */
    private function updatePresetProduct(
        int $id,
        int $presetId,
        ProductsUpdateInput $input,
    ): ResponseInterface {
        [$product] = $this->lockPresetProduct($id, $presetId);

        $this->saveProductUpdate($product, $input);

        if ($product->hasUpdated('price')) {
            $this->updatePresetTotalPrice($presetId);
        }

        return $this->updated(['data' => $this->getProductResponseData($product)]);
    }

    /**
     * @throws ProductDeletionFailed
     */
    private function updatePresetProductTotals(int $presetId): void
    {
        $updated = $this->db->execute(
            'UPDATE presets
             SET total_price = (SELECT SUM(price) FROM products WHERE preset_id = ?),
                 product_count = (SELECT COUNT(*) FROM products WHERE preset_id = ?)
             WHERE id = ?',
            [$presetId, $presetId, $presetId],
        );

        if (!$updated) {
            throw ProductDeletionFailed::totalsUpdateFailed();
        }
    }

    /**
     * @throws ProductUpdateFailed
     */
    private function updatePresetTotalPrice(int $presetId): void
    {
        $updated = $this->db->execute(
            'UPDATE presets
             SET total_price = (SELECT SUM(price) FROM products WHERE preset_id = ?)
             WHERE id = ?',
            [$presetId, $presetId],
        );

        if (!$updated) {
            throw ProductUpdateFailed::totalUpdateFailed();
        }
    }
}
