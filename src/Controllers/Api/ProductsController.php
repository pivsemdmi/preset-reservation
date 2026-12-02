<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Exceptions\Controllers\InvalidRequestData;
use App\Exceptions\Controllers\PageOutOfRange;
use App\Exceptions\Controllers\ProductMembershipChanged;
use App\Exceptions\Controllers\ProductPresetReserved;
use App\Exceptions\Models\PresetProductTotalPriceUpdateFailed;
use App\Exceptions\Models\PresetProductTotalsUpdateFailed;
use App\Exceptions\Models\ProductCreationFailed;
use App\Exceptions\Models\ProductDeletionFailed;
use App\Exceptions\Models\ProductNotFound;
use App\Exceptions\Models\ProductUpdateFailed;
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

        try {
            return $this->createProduct($input);
        } catch (ProductCreationFailed $error) {
            error_log((string) $error);

            return $this->internalError();
        }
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
            $product = Products::requireFirstById($productId);

            return $this->transaction(
                fn (): ResponseInterface => $product->isFree()
                    ? $this->deleteFreeProduct($productId)
                    : $this->deletePresetProduct($productId, $product->preset_id),
            );
        } catch (ProductNotFound) {
            return $this->notFound();
        } catch (ProductMembershipChanged) {
            return $this->conflict('PRODUCT_MEMBERSHIP_CHANGED');
        } catch (ProductPresetReserved) {
            return $this->conflict('PRESET_IS_IMMUTABLE');
        } catch (PresetProductTotalsUpdateFailed $error) {
            error_log((string) $error);

            return $this->internalError();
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
            $product = Products::requireFirstById($productId);

            return $this->transaction(
                fn (): ResponseInterface => $product->isFree()
                    ? $this->updateFreeProduct($productId, $input)
                    : $this->updatePresetProduct($productId, $product->preset_id, $input),
            );
        } catch (ProductNotFound) {
            return $this->notFound();
        } catch (ProductMembershipChanged) {
            return $this->conflict('PRODUCT_MEMBERSHIP_CHANGED');
        } catch (ProductPresetReserved) {
            return $this->conflict('PRESET_IS_IMMUTABLE');
        } catch (PresetProductTotalPriceUpdateFailed $error) {
            error_log((string) $error);

            return $this->internalError();
        } catch (ProductUpdateFailed $error) {
            error_log((string) $error);

            return $this->internalError();
        }
    }

    /**
     * @throws ProductCreationFailed
     */
    private function createProduct(ProductsCreateInput $input): ResponseInterface
    {
        $product = Products::newFreeProduct($input->name, $input->price);

        if (!$product->create()) {
            throw ProductCreationFailed::createFailed();
        }

        return $this->created(['data' => $this->getProductResponseData($product)]);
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

        $product->deleteOrFail();

        return $this->deleted(['data' => ['id' => $product->id]]);
    }

    /**
     * @param  positive-int                    $id
     * @param  positive-int                    $presetId
     * @throws PresetProductTotalsUpdateFailed
     * @throws ProductDeletionFailed
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     * @throws ProductPresetReserved
     */
    private function deletePresetProduct(int $id, int $presetId): ResponseInterface
    {
        [$product, $preset] = $this->lockPresetProduct($id, $presetId);

        if ($preset->hasOneProduct()) {
            return $this->conflict('PRESET_REQUIRES_PRODUCTS');
        }

        $product->deleteOrFail();

        Presets::updateProductCountAndTotalPriceById($this->db, $presetId);

        return $this->deleted(['data' => ['id' => $product->id]]);
    }

    /**
     * @return array{
     *     id:        int,
     *     name:      string,
     *     price:     int,
     *     preset_id: int|null,
     * }
     */
    private function getProductResponseData(Products $product): array
    {
        return [
            'id'        => $product->id ?? throw new \LogicException('Expected a product ID.'),
            'name'      => $product->name ?? throw new \LogicException('Expected a product name.'),
            'price'     => $product->price ?? throw new \LogicException(
                'Expected a product price.',
            ),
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
        $product = Products::requireFirstByIdForUpdate($id);

        if (!$product->isFree()) {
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
        $preset = Presets::findFirstByIdForUpdate($presetId);

        $product = Products::requireFirstByIdForUpdate($id);

        if ($preset === null || !$product->hasPresetId($presetId)) {
            throw new ProductMembershipChanged();
        }

        if ($preset->isReserved()) {
            throw new ProductPresetReserved();
        }

        return [$product, $preset];
    }

    /**
     * @throws ProductUpdateFailed
     */
    private function saveProductUpdate(Products $product, ProductsUpdateInput $input): void
    {
        $product->applyUpdate(
            $input->name,
            $input->price,
        );

        $product->updateOrFail();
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
     * @param  positive-int                        $id
     * @param  positive-int                        $presetId
     * @throws PresetProductTotalPriceUpdateFailed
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

        if ($product->hasUpdatedPrice()) {
            Presets::updateProductTotalPriceById($this->db, $presetId);
        }

        return $this->updated(['data' => $this->getProductResponseData($product)]);
    }
}
