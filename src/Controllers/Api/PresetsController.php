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
            return $this->transaction(function () use ($presetId, $input): ResponseInterface {
                $preset = Presets::requireFirstByIdForUpdate($presetId);

                $preset->assertAvailable();

                $product = Products::requireFirstByIdForUpdate($input->productId);

                $product->assignToPreset($presetId);

                $product->updateOrFail();

                Presets::updateProductCountAndTotalPriceById($this->db, $presetId);

                $preset = Presets::findFirstByIdForUpdate($presetId)
                    ?? throw new \LogicException('Expected the locked preset.');

                return $this->updated(new ItemResponseOutput(PresetOutput::fromModel($preset)));
            });
        } catch (PresetNotFound) {
            return $this->notFound();
        } catch (PresetReserved) {
            return $this->conflict('PRESET_IS_IMMUTABLE');
        } catch (ProductNotFound) {
            return $this->notFound();
        } catch (ProductAlreadyAssigned) {
            return $this->conflict('PRODUCT_ALREADY_ASSIGNED');
        }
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
            return $this->transaction(function () use ($input): ResponseInterface {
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

                return $this->created(new ItemResponseOutput(PresetOutput::fromModel($preset)));
            });
        } catch (ProductNotFound) {
            return $this->notFound();
        } catch (ProductAlreadyAssigned) {
            return $this->conflict('PRODUCT_ALREADY_ASSIGNED');
        }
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
            return $this->transaction(function () use ($presetId): ResponseInterface {
                $preset = Presets::requireFirstByIdForUpdate($presetId);

                $preset->assertAvailable();

                Products::releaseByPresetId($this->db, $presetId);

                $preset->deleteOrFail();

                return $this->deleted(new ItemResponseOutput(
                    DeletedResourceOutput::fromValues(id: $presetId),
                ));
            });
        } catch (PresetNotFound) {
            return $this->notFound();
        } catch (PresetReserved) {
            return $this->conflict('PRESET_IS_IMMUTABLE');
        }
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

        $parameters = [
            'columns' => [
                'id',
                'name',
                'status',
                'product_count',
                'total_price',
                'price',
            ],
            'order'   => sprintf(
                '%s %s, id %s',
                $query->sort,
                strtoupper($query->direction),
                strtoupper($query->direction),
            ),
        ];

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
            return $this->transaction(function () use ($presetId, $productId): ResponseInterface {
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

                return $this->updated(new ItemResponseOutput(PresetOutput::fromModel($preset)));
            });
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

        $reserved = Presets::reserveById($this->db, $presetId);

        if ($reserved) {
            return $this->ok(new ItemResponseOutput(
                PresetReservationOutput::fromValues(
                    id: $presetId,
                    status: Presets::STATUS_RESERVED,
                ),
            ));
        }

        try {
            Presets::requireFirstById($presetId);
        } catch (PresetNotFound) {
            return $this->notFound();
        }

        return $this->conflict('PRESET_ALREADY_RESERVED');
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
            return $this->transaction(function () use ($presetId, $input): ResponseInterface {
                $preset = Presets::requireFirstByIdForUpdate($presetId);

                $preset->assertAvailable();

                $preset->applyUpdate($input->name, $input->price);

                $preset->updateOrFail();

                return $this->updated(new ItemResponseOutput(PresetOutput::fromModel($preset)));
            });
        } catch (PresetNotFound) {
            return $this->notFound();
        } catch (PresetReserved) {
            return $this->conflict('PRESET_IS_IMMUTABLE');
        }
    }
}
