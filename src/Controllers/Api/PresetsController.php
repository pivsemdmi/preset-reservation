<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Exceptions\Controllers\InvalidRequestData;
use App\Exceptions\Controllers\PageOutOfRange;
use App\Exceptions\Models\PresetReservationFailed;
use App\Input\Controllers\Api\PresetsIndexInput;
use App\Models\Presets;
use App\Output\Controllers\Api\ItemResponseOutput;
use App\Output\Controllers\Api\PageResponseOutput;
use App\Output\Controllers\Api\PresetPreviewOutput;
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

        $output = new PageResponseOutput(
            items: $this->extractPaginateItems($paginate),
            page: $query->page,
            perPage: $query->perPage,
            total: $paginate->getTotalItems(),
            totalPages: $paginate->getLast(),
        );

        return $this->ok($output->toArray());
    }

    /**
     * @throws PresetReservationFailed
     */
    public function reserveAction(string $id): ResponseInterface
    {
        $presetId = $this->filterModelId($id);

        if ($presetId === false) {
            return $this->notFound();
        }

        if (!$this->authentication->isAuthenticated()) {
            return $this->unauthenticated();
        }

        $reserved = Presets::reserveById($this->db, $presetId);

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

        $output = new ItemResponseOutput(
            PresetPreviewOutput::fromModel($preset, $relatedProducts),
        );

        return $this->ok($output->toArray());
    }
}
