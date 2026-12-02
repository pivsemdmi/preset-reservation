<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Exceptions\Controllers\InvalidRequestData;
use App\Exceptions\Controllers\PageOutOfRange;
use App\Input\Controllers\Api\PresetsIndexInput;
use App\Models\Presets;
use CuyZ\Valinor\Mapper\MappingError;
use Phalcon\Http\ResponseInterface;
use Phalcon\Mvc\Model\ResultsetInterface;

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

        $updated = $this->db->execute(
            'UPDATE presets SET status = ? WHERE id = ? AND status = ?',
            [Presets::STATUS_RESERVED, $presetId, Presets::STATUS_AVAILABLE],
        );

        if (!$updated) {
            throw new \RuntimeException('Could not reserve preset.');
        }

        if ($this->db->affectedRows() === 1) {
            return $this->ok([
                'data' => [
                    'id'     => $presetId,
                    'status' => Presets::STATUS_RESERVED,
                ],
            ]);
        }

        $preset = Presets::findFirst([
            'conditions' => 'id = :id:',
            'bind'       => ['id' => $presetId],
        ]);

        if (!$preset instanceof Presets) {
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

        $preset = Presets::findFirst([
            'conditions' => 'id = :id:',
            'bind'       => ['id' => $presetId],
        ]);

        if (!$preset instanceof Presets) {
            return $this->notFound();
        }

        $relatedProducts = $preset->getRelated('products', [
            'columns' => ['name', 'price'],
        ]);

        if (!$relatedProducts instanceof ResultsetInterface) {
            throw new \LogicException('Expected the products relationship to return a result set.');
        }

        return $this->ok([
            'data' => $preset->toArray([
                'id',
                'name',
                'status',
                'product_count',
                'total_price',
                'price',
            ]) + [
                'products' => $relatedProducts->toArray(),
            ],
        ]);
    }
}
