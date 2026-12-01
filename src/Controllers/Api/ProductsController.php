<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Exceptions\Controllers\InvalidRequestData;
use App\Exceptions\Controllers\PageOutOfRange;
use App\Input\Controllers\Api\ProductsCreateInput;
use App\Input\Controllers\Api\ProductsIndexInput;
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

        return $this->created([
            'data' => [
                'id'        => (int) $product->id,
                'name'      => $product->name,
                'price'     => $product->price,
                'preset_id' => $product->preset_id,
            ],
        ]);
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
}
