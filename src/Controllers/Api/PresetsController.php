<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Exceptions\Controllers\InvalidRequestData;
use App\Exceptions\Controllers\PageOutOfRange;
use App\Exceptions\Models\PresetReservationFailed;
use App\Input\Controllers\Api\PresetsIndexInput;
use App\Models\Presets;
use CuyZ\Valinor\Mapper\MappingError;
use Phalcon\Http\ResponseInterface;

final class PresetsController extends AbstractApiController
{
    public function indexAction(): ResponseInterface
    {
        if (!$this->authentication->isAuthenticated()) {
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

    public function reserveAction(string $id): ResponseInterface
    {
        $presetId = $this->filterModelId($id);

        if ($presetId === false) {
            return $this->notFound();
        }

        if (!$this->authentication->isAuthenticated()) {
            return $this->unauthenticated();
        }

        try {
            $reserved = Presets::reserveById($this->db, $presetId);
        } catch (PresetReservationFailed $error) {
            error_log((string) $error);

            return $this->internalError();
        }

        if ($reserved) {
            return $this->ok([
                'data' => [
                    'id'     => $presetId,
                    'status' => Presets::STATUS_RESERVED,
                ],
            ]);
        }

        $preset = Presets::findFirstById($presetId);

        if ($preset === null) {
            return $this->notFound();
        }

        return $this->conflict('PRESET_ALREADY_RESERVED');
    }

    public function showAction(string $id): ResponseInterface
    {
        $presetId = $this->filterModelId($id);

        if ($presetId === false) {
            return $this->notFound();
        }

        if (!$this->authentication->isAuthenticated()) {
            return $this->unauthenticated();
        }

        $preset = Presets::findFirstById($presetId);

        if ($preset === null) {
            return $this->notFound();
        }

        $relatedProducts = $preset->getRelatedProducts([
            'columns' => ['name', 'price'],
        ]);

        return $this->ok([
            'data' => [
                'id'            => $preset->id ?? throw new \LogicException(
                    'Expected a preset ID.',
                ),
                'name'          => $preset->name ?? throw new \LogicException(
                    'Expected a preset name.',
                ),
                'status'        => $preset->status ?? throw new \LogicException(
                    'Expected a preset status.',
                ),
                'product_count' => $preset->product_count ?? throw new \LogicException(
                    'Expected a preset product count.',
                ),
                'total_price'   => $preset->total_price ?? throw new \LogicException(
                    'Expected a preset total price.',
                ),
                'price'         => $preset->price ?? throw new \LogicException(
                    'Expected a preset price.',
                ),
                'products'      => $relatedProducts->toArray(),
            ],
        ]);
    }
}
