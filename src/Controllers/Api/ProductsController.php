<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Exceptions\Controllers\InvalidModelId;
use App\Exceptions\Controllers\InvalidRequestData;
use App\Exceptions\Controllers\PageOutOfRange;
use App\Exceptions\Controllers\ProductMembershipChanged;
use App\Exceptions\Models\PresetProductTotalPriceUpdateFailed;
use App\Exceptions\Models\PresetProductTotalsUpdateFailed;
use App\Exceptions\Models\PresetRequiresProducts;
use App\Exceptions\Models\PresetReserved;
use App\Exceptions\Models\ProductAlreadyAssigned;
use App\Exceptions\Models\ProductCreationFailed;
use App\Exceptions\Models\ProductDeletionFailed;
use App\Exceptions\Models\ProductNotFound;
use App\Exceptions\Models\ProductPresetMismatch;
use App\Exceptions\Models\ProductUpdateFailed;
use App\Exceptions\Plugins\ManagerRoleRequired;
use App\Exceptions\Plugins\Unauthenticated;
use App\Input\Controllers\Api\ProductsCreateInput;
use App\Input\Controllers\Api\ProductsIndexInput;
use App\Input\Controllers\Api\ProductsUpdateInput;
use App\Models\Presets;
use App\Models\Products;
use App\Output\Controllers\Api\DeletedResourceOutput;
use App\Output\Controllers\Api\ItemResponseOutput;
use App\Output\Controllers\Api\PageResponseOutput;
use App\Output\Controllers\Api\ProductOutput;
use CuyZ\Valinor\Mapper\MappingError;
use Phalcon\Http\ResponseInterface;

final class ProductsController extends AbstractApiController
{
    /**
     * @throws ProductCreationFailed
     */
    public function createAction(): ResponseInterface
    {
        try {
            $this->assertManagerRole();
        } catch (Unauthenticated) {
            return $this->unauthenticated();
        } catch (ManagerRoleRequired) {
            return $this->forbidden();
        }

        try {
            $input = $this->mapInput(ProductsCreateInput::class);
        } catch (InvalidRequestData) {
            return $this->invalidRequestData();
        } catch (MappingError $error) {
            return $this->mappingFailed($error);
        }

        return $this->createProduct($input);
    }

    /**
     * @throws PresetProductTotalsUpdateFailed
     * @throws ProductDeletionFailed
     */
    public function deleteAction(string $id): ResponseInterface
    {
        try {
            $productId = $this->requireModelId($id);
        } catch (InvalidModelId) {
            return $this->notFound();
        }

        try {
            $this->assertManagerRole();
        } catch (Unauthenticated) {
            return $this->unauthenticated();
        } catch (ManagerRoleRequired) {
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
        } catch (PresetReserved) {
            return $this->conflict('PRESET_IS_IMMUTABLE');
        } catch (PresetRequiresProducts) {
            return $this->conflict('PRESET_REQUIRES_PRODUCTS');
        }
    }

    public function indexAction(): ResponseInterface
    {
        try {
            $this->assertManagerRole();
        } catch (Unauthenticated) {
            return $this->unauthenticated();
        } catch (ManagerRoleRequired) {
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

        return $this->ok(PageResponseOutput::fromRepository(
            items: ProductOutput::fromPaginateRows($paginate),
            paginate: $paginate,
        ));
    }

    /**
     * @throws PresetProductTotalPriceUpdateFailed
     * @throws ProductUpdateFailed
     */
    public function updateAction(string $id): ResponseInterface
    {
        try {
            $productId = $this->requireModelId($id);
        } catch (InvalidModelId) {
            return $this->notFound();
        }

        try {
            $this->assertManagerRole();
        } catch (Unauthenticated) {
            return $this->unauthenticated();
        } catch (ManagerRoleRequired) {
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
        } catch (PresetReserved) {
            return $this->conflict('PRESET_IS_IMMUTABLE');
        }
    }

    /**
     * @throws ProductCreationFailed
     */
    private function createProduct(ProductsCreateInput $input): ResponseInterface
    {
        $product = Products::newFreeProduct($input->name, $input->price);

        $product->createOrFail();

        return $this->created(new ItemResponseOutput(ProductOutput::fromModel($product)));
    }

    /**
     * @param  positive-int             $id
     * @throws ProductDeletionFailed
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     */
    private function deleteFreeProduct(int $id): ResponseInterface
    {
        $product = $this->requireFreeProductForUpdate($id);

        $product->deleteOrFail();

        return $this->deleted(new ItemResponseOutput(
            DeletedResourceOutput::fromValues(id: $id),
        ));
    }

    /**
     * @param  positive-int                    $id
     * @param  positive-int                    $presetId
     * @throws PresetProductTotalsUpdateFailed
     * @throws PresetRequiresProducts
     * @throws PresetReserved
     * @throws ProductDeletionFailed
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     */
    private function deletePresetProduct(int $id, int $presetId): ResponseInterface
    {
        [$product, $preset] = $this->requirePresetProductForUpdate($id, $presetId);

        $preset->assertAvailable();

        $preset->assertCanRemoveProduct();

        $product->deleteOrFail();

        Presets::updateProductCountAndTotalPriceById($this->db, $presetId);

        return $this->deleted(new ItemResponseOutput(
            DeletedResourceOutput::fromValues(id: $id),
        ));
    }

    /**
     * @param  positive-int             $id
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     */
    private function requireFreeProductForUpdate(int $id): Products
    {
        $product = Products::requireFirstByIdForUpdate($id);

        try {
            $product->assertFree();
        } catch (ProductAlreadyAssigned $exception) {
            throw ProductMembershipChanged::fromProductAlreadyAssigned($exception);
        }

        return $product;
    }

    /**
     * @param  positive-int             $id
     * @param  positive-int             $presetId
     * @return array{Products, Presets}
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     */
    private function requirePresetProductForUpdate(int $id, int $presetId): array
    {
        $preset = Presets::findFirstByIdForUpdate($presetId);

        $product = Products::requireFirstByIdForUpdate($id);

        if ($preset === null) {
            throw new ProductMembershipChanged();
        }

        try {
            $product->assertPresetId($presetId);
        } catch (ProductPresetMismatch $exception) {
            throw ProductMembershipChanged::fromProductPresetMismatch($exception);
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
        $product = $this->requireFreeProductForUpdate($id);

        $this->saveProductUpdate($product, $input);

        return $this->updated(new ItemResponseOutput(ProductOutput::fromModel($product)));
    }

    /**
     * @param  positive-int                        $id
     * @param  positive-int                        $presetId
     * @throws PresetProductTotalPriceUpdateFailed
     * @throws PresetReserved
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     * @throws ProductUpdateFailed
     */
    private function updatePresetProduct(
        int $id,
        int $presetId,
        ProductsUpdateInput $input,
    ): ResponseInterface {
        [$product, $preset] = $this->requirePresetProductForUpdate($id, $presetId);

        $preset->assertAvailable();

        $this->saveProductUpdate($product, $input);

        if ($product->hasUpdatedPrice()) {
            Presets::updateProductTotalPriceById($this->db, $presetId);
        }

        return $this->updated(new ItemResponseOutput(ProductOutput::fromModel($product)));
    }
}
