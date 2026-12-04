<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Exceptions\Controllers\InvalidModelId;
use App\Exceptions\Controllers\InvalidRequestData;
use App\Exceptions\Controllers\PageOutOfRange;
use App\Exceptions\Models\PresetCreationFailed;
use App\Exceptions\Models\PresetDeletionFailed;
use App\Exceptions\Models\PresetNotFound;
use App\Exceptions\Models\PresetProductsReleaseFailed;
use App\Exceptions\Models\PresetProductTotalsUpdateFailed;
use App\Exceptions\Models\PresetRequiresProducts;
use App\Exceptions\Models\PresetReservationFailed;
use App\Exceptions\Models\PresetReserved;
use App\Exceptions\Models\PresetUpdateFailed;
use App\Exceptions\Models\ProductAlreadyAssigned;
use App\Exceptions\Models\ProductNotFound;
use App\Exceptions\Models\ProductPresetMismatch;
use App\Exceptions\Models\ProductUpdateFailed;
use App\Exceptions\Plugins\ManagerRoleRequired;
use App\Exceptions\Plugins\Unauthenticated;
use App\Input\Controllers\Api\PresetsAddProductInput;
use App\Input\Controllers\Api\PresetsCreateInput;
use App\Input\Controllers\Api\PresetsIndexInput;
use App\Input\Controllers\Api\PresetsUpdateInput;
use App\Models\Presets;
use App\Models\Products;
use App\Output\Controllers\Api\DeletedResourceOutput;
use App\Output\Controllers\Api\ItemResponseOutput;
use App\Output\Controllers\Api\PageResponseOutput;
use App\Output\Controllers\Api\PresetOutput;
use App\Output\Controllers\Api\PresetPreviewOutput;
use App\Output\Controllers\Api\PresetReservationOutput;
use CuyZ\Valinor\Mapper\MappingError;
use Phalcon\Http\ResponseInterface;

final class PresetsController extends AbstractApiController
{
    /**
     * @throws PresetProductTotalsUpdateFailed
     * @throws ProductUpdateFailed
     */
    public function addProductAction(string $id): ResponseInterface
    {
        try {
            $presetId = $this->requireModelId($id);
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
            $input = $this->mapInput(PresetsAddProductInput::class);
        } catch (InvalidRequestData) {
            return $this->invalidRequestData();
        } catch (MappingError $error) {
            return $this->mappingFailed($error);
        }

        try {
            $output = $this->addProduct($presetId, $input);
        } catch (PresetNotFound) {
            return $this->notFound();
        } catch (PresetReserved) {
            return $this->conflict('PRESET_IS_IMMUTABLE');
        } catch (ProductNotFound) {
            return $this->notFound();
        } catch (ProductAlreadyAssigned) {
            return $this->conflict('PRODUCT_ALREADY_ASSIGNED');
        }

        return $this->updated(new ItemResponseOutput($output));
    }

    /**
     * @throws PresetCreationFailed
     * @throws PresetProductTotalsUpdateFailed
     * @throws ProductUpdateFailed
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
            $input = $this->mapInput(PresetsCreateInput::class);
        } catch (InvalidRequestData) {
            return $this->invalidRequestData();
        } catch (MappingError $error) {
            return $this->mappingFailed($error);
        }

        if ($input->hasDuplicateProductIds()) {
            return $this->validationFailed([
                'product_ids' => ['Use each product ID once.'],
            ]);
        }

        try {
            $output = $this->createPreset($input);
        } catch (ProductNotFound) {
            return $this->notFound();
        } catch (ProductAlreadyAssigned) {
            return $this->conflict('PRODUCT_ALREADY_ASSIGNED');
        }

        return $this->created(new ItemResponseOutput($output));
    }

    /**
     * @throws PresetDeletionFailed
     * @throws PresetProductsReleaseFailed
     */
    public function deleteAction(string $id): ResponseInterface
    {
        try {
            $presetId = $this->requireModelId($id);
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
            $output = $this->deletePreset($presetId);
        } catch (PresetNotFound) {
            return $this->notFound();
        } catch (PresetReserved) {
            return $this->conflict('PRESET_IS_IMMUTABLE');
        }

        return $this->deleted(new ItemResponseOutput($output));
    }

    public function indexAction(): ResponseInterface
    {
        try {
            $this->assertAuthenticated();
        } catch (Unauthenticated) {
            return $this->unauthenticated();
        }

        try {
            $query = $this->mapInput(PresetsIndexInput::class);
        } catch (InvalidRequestData) {
            return $this->invalidRequestData();
        } catch (MappingError $error) {
            return $this->mappingFailed($error);
        }

        $direction = strtoupper($query->direction);

        $parameters = [
            'columns' => [
                'id',
                'name',
                'status',
                'product_count',
                'total_price',
                'price',
            ],
            'order'   => sprintf('id %s', $direction),
        ];

        if ($query->sort !== 'id') {
            $parameters['order'] = sprintf(
                '%s %s, id %s',
                $query->sort,
                $direction,
                $direction,
            );
        }

        if ($query->status !== null) {
            $parameters += [
                'conditions' => 'status = :status:',
                'bind'       => ['status' => $query->status],
            ];
        }

        try {
            $paginate = $this->paginateModel([
                'model'      => Presets::class,
                'page'       => $query->page,
                'limit'      => $query->perPage,
                'parameters' => $parameters,
            ]);
        } catch (PageOutOfRange) {
            return $this->pageOutOfRange();
        }

        return $this->ok(PageResponseOutput::fromRepository(
            items: PresetOutput::fromPaginateRows($paginate),
            paginate: $paginate,
        ));
    }

    /**
     * @throws PresetProductTotalsUpdateFailed
     * @throws ProductUpdateFailed
     */
    public function removeProductAction(string $id, string $productId): ResponseInterface
    {
        try {
            $presetId  = $this->requireModelId($id);
            $productId = $this->requireModelId($productId);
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
            $output = $this->removeProduct($presetId, $productId);
        } catch (PresetNotFound) {
            return $this->notFound();
        } catch (PresetReserved) {
            return $this->conflict('PRESET_IS_IMMUTABLE');
        } catch (ProductNotFound) {
            return $this->notFound();
        } catch (ProductPresetMismatch) {
            return $this->notFound();
        } catch (PresetRequiresProducts) {
            return $this->conflict('PRESET_REQUIRES_PRODUCTS');
        }

        return $this->updated(new ItemResponseOutput($output));
    }

    /**
     * @throws PresetReservationFailed
     */
    public function reserveAction(string $id): ResponseInterface
    {
        try {
            $presetId = $this->requireModelId($id);
        } catch (InvalidModelId) {
            return $this->notFound();
        }

        try {
            $this->assertAuthenticated();
        } catch (Unauthenticated) {
            return $this->unauthenticated();
        }

        try {
            Presets::reserveById($this->db, $presetId);
        } catch (PresetNotFound) {
            return $this->notFound();
        } catch (PresetReserved) {
            return $this->conflict('PRESET_ALREADY_RESERVED');
        }

        return $this->ok(new ItemResponseOutput(
            PresetReservationOutput::fromValues(
                id: $presetId,
                status: Presets::STATUS_RESERVED,
            ),
        ));
    }

    public function showAction(string $id): ResponseInterface
    {
        try {
            $presetId = $this->requireModelId($id);
        } catch (InvalidModelId) {
            return $this->notFound();
        }

        try {
            $this->assertAuthenticated();
        } catch (Unauthenticated) {
            return $this->unauthenticated();
        }

        try {
            $preset = Presets::requireFirstById($presetId);
        } catch (PresetNotFound) {
            return $this->notFound();
        }

        $relatedProducts = $preset->getRelatedProducts([
            'columns' => ['name', 'price'],
        ]);

        return $this->ok(new ItemResponseOutput(
            PresetPreviewOutput::fromModel($preset, $relatedProducts),
        ));
    }

    /**
     * @throws PresetUpdateFailed
     */
    public function updateAction(string $id): ResponseInterface
    {
        try {
            $presetId = $this->requireModelId($id);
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
            $input = $this->mapInput(PresetsUpdateInput::class);
        } catch (InvalidRequestData) {
            return $this->invalidRequestData();
        } catch (MappingError $error) {
            return $this->mappingFailed($error);
        }

        if ($input->isEmpty()) {
            return $this->invalidRequestData();
        }

        try {
            $output = $this->updatePreset($presetId, $input);
        } catch (PresetNotFound) {
            return $this->notFound();
        } catch (PresetReserved) {
            return $this->conflict('PRESET_IS_IMMUTABLE');
        }

        return $this->updated(new ItemResponseOutput($output));
    }

    /**
     * @param  positive-int                    $presetId
     * @throws PresetNotFound
     * @throws PresetProductTotalsUpdateFailed
     * @throws PresetReserved
     * @throws ProductAlreadyAssigned
     * @throws ProductNotFound
     * @throws ProductUpdateFailed
     */
    private function addProduct(int $presetId, PresetsAddProductInput $input): PresetOutput
    {
        return $this->transaction(function () use ($presetId, $input): PresetOutput {
            $preset = Presets::requireFirstByIdForUpdate($presetId);

            $preset->assertAvailable();

            $product = Products::requireFirstByIdForUpdate($input->productId);

            $product->assignToPreset($presetId);

            $product->updateOrFail();

            Presets::updateProductCountAndTotalPriceById($this->db, $presetId);

            $preset = Presets::findFirstByIdForUpdate($presetId)
                ?? throw new \LogicException('Expected the locked preset.');

            return PresetOutput::fromModel($preset);
        });
    }

    /**
     * @throws PresetCreationFailed
     * @throws PresetProductTotalsUpdateFailed
     * @throws ProductAlreadyAssigned
     * @throws ProductNotFound
     * @throws ProductUpdateFailed
     */
    private function createPreset(PresetsCreateInput $input): PresetOutput
    {
        return $this->transaction(function () use ($input): PresetOutput {
            $preset = Presets::newAvailablePreset($input->name, $input->price);

            $preset->createOrFail();

            $presetId = $preset->id;

            $productIds = $input->productIds;

            sort($productIds);

            foreach ($productIds as $productId) {
                $product = Products::requireFirstByIdForUpdate($productId);

                $product->assignToPreset($presetId);

                $product->updateOrFail();
            }

            Presets::updateProductCountAndTotalPriceById($this->db, $presetId);

            $preset = Presets::findFirstByIdForUpdate($presetId)
                ?? throw new \LogicException('Expected the locked preset.');

            return PresetOutput::fromModel($preset);
        });
    }

    /**
     * @param  positive-int                $id
     * @throws PresetDeletionFailed
     * @throws PresetNotFound
     * @throws PresetProductsReleaseFailed
     * @throws PresetReserved
     */
    private function deletePreset(int $id): DeletedResourceOutput
    {
        return $this->transaction(function () use ($id): DeletedResourceOutput {
            $preset = Presets::requireFirstByIdForUpdate($id);

            $preset->assertAvailable();

            Products::releaseByPresetId($this->db, $id);

            $preset->deleteOrFail();

            return DeletedResourceOutput::fromValues(id: $id);
        });
    }

    /**
     * @param  positive-int                    $presetId
     * @param  positive-int                    $productId
     * @throws PresetNotFound
     * @throws PresetProductTotalsUpdateFailed
     * @throws PresetRequiresProducts
     * @throws PresetReserved
     * @throws ProductNotFound
     * @throws ProductPresetMismatch
     * @throws ProductUpdateFailed
     */
    private function removeProduct(int $presetId, int $productId): PresetOutput
    {
        return $this->transaction(function () use ($presetId, $productId): PresetOutput {
            $preset = Presets::requireFirstByIdForUpdate($presetId);

            $preset->assertAvailable();

            $product = Products::requireFirstByIdForUpdate($productId);

            $product->assertPresetId($presetId);

            $preset->assertCanRemoveProduct();

            $product->releaseFromPreset();

            $product->updateOrFail();

            Presets::updateProductCountAndTotalPriceById($this->db, $presetId);

            $preset = Presets::findFirstByIdForUpdate($presetId)
                ?? throw new \LogicException('Expected the locked preset.');

            return PresetOutput::fromModel($preset);
        });
    }

    /**
     * @param  positive-int       $id
     * @throws PresetNotFound
     * @throws PresetReserved
     * @throws PresetUpdateFailed
     */
    private function updatePreset(int $id, PresetsUpdateInput $input): PresetOutput
    {
        return $this->transaction(function () use ($id, $input): PresetOutput {
            $preset = Presets::requireFirstByIdForUpdate($id);

            $preset->assertAvailable();

            $preset->applyUpdate($input->name, $input->price);

            $preset->updateOrFail();

            return PresetOutput::fromModel($preset);
        });
    }
}
