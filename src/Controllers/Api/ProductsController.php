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

        $output = $this->createProduct($input);

        return $this->created(new ItemResponseOutput($output));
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

            $output = $this->transaction(
                fn (): DeletedResourceOutput => $this->deleteProduct($productId, $product),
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

        return $this->deleted(new ItemResponseOutput($output));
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

            $output = $this->transaction(
                fn (): ProductOutput => $this->updateProduct($productId, $product, $input),
            );
        } catch (ProductNotFound) {
            return $this->notFound();
        } catch (ProductMembershipChanged) {
            return $this->conflict('PRODUCT_MEMBERSHIP_CHANGED');
        } catch (PresetReserved) {
            return $this->conflict('PRESET_IS_IMMUTABLE');
        }

        return $this->updated(new ItemResponseOutput($output));
    }

    /**
     * @throws ProductCreationFailed
     */
    private function createProduct(ProductsCreateInput $input): ProductOutput
    {
        $product = Products::newFreeProduct($input->name, $input->price);

        $product->createOrFail();

        return ProductOutput::fromModel($product);
    }

    /**
     * @param  positive-int             $id
     * @throws ProductDeletionFailed
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     */
    private function deleteFreeProduct(int $id): DeletedResourceOutput
    {
        $product = $this->requireFreeProductForUpdate($id);

        $product->deleteOrFail();

        return DeletedResourceOutput::fromValues(id: $id);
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
    private function deletePresetProduct(int $id, int $presetId): DeletedResourceOutput
    {
        [$product, $preset] = $this->requirePresetProductForUpdate($id, $presetId);

        $preset->assertAvailable();

        $preset->assertCanRemoveProduct();

        $product->deleteOrFail();

        Presets::updateProductCountAndTotalPriceById($this->db, $presetId);

        return DeletedResourceOutput::fromValues(id: $id);
    }

    /**
     * @param  positive-int                    $id
     * @throws PresetProductTotalsUpdateFailed
     * @throws PresetRequiresProducts
     * @throws PresetReserved
     * @throws ProductDeletionFailed
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     */
    private function deleteProduct(int $id, Products $product): DeletedResourceOutput
    {
        return $product->isFree()
            ? $this->deleteFreeProduct($id)
            : $this->deletePresetProduct($id, $product->preset_id);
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
     * @param  positive-int             $id
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     * @throws ProductUpdateFailed
     */
    private function updateFreeProduct(
        int $id,
        ProductsUpdateInput $input,
    ): ProductOutput {
        $product = $this->requireFreeProductForUpdate($id);

        $product->applyUpdate(
            $input->name,
            $input->price,
        );

        $product->updateOrFail();

        return ProductOutput::fromModel($product);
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
    ): ProductOutput {
        [$product, $preset] = $this->requirePresetProductForUpdate($id, $presetId);

        $preset->assertAvailable();

        $product->applyUpdate(
            $input->name,
            $input->price,
        );

        $product->updateOrFail();

        if ($product->hasUpdatedPrice()) {
            Presets::updateProductTotalPriceById($this->db, $presetId);
        }

        return ProductOutput::fromModel($product);
    }

    /**
     * @param  positive-int                        $id
     * @throws PresetProductTotalPriceUpdateFailed
     * @throws PresetReserved
     * @throws ProductMembershipChanged
     * @throws ProductNotFound
     * @throws ProductUpdateFailed
     */
    private function updateProduct(
        int $id,
        Products $product,
        ProductsUpdateInput $input,
    ): ProductOutput {
        return $product->isFree()
            ? $this->updateFreeProduct($id, $input)
            : $this->updatePresetProduct($id, $product->preset_id, $input);
    }
}
