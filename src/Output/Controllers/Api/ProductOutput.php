<?php

declare(strict_types=1);

namespace App\Output\Controllers\Api;

use App\Models\Products;
use App\Output\OutputRow;
use App\Output\PaginationRows;
use Phalcon\Contracts\Paginator\Repository;

/**
 * @phpstan-type ProductData array{
 *     id:        positive-int,
 *     name:      string,
 *     price:     int<0, max>,
 *     preset_id: positive-int|null,
 * }
 *
 * @implements OutputInterface<ProductData>
 */
final readonly class ProductOutput implements OutputInterface
{
    /**
     * @param positive-int      $id
     * @param int<0, max>       $price
     * @param positive-int|null $presetId
     */
    private function __construct(
        private int $id,
        private string $name,
        private int $price,
        private ?int $presetId,
    ) {
    }

    public static function fromModel(Products $product): self
    {
        return new self(
            id: $product->id ?? throw new \LogicException('Expected a product ID.'),
            name: $product->name ?? throw new \LogicException('Expected a product name.'),
            price: $product->price ?? throw new \LogicException('Expected a product price.'),
            presetId: $product->preset_id,
        );
    }

    /**
     * @return list<self>
     */
    public static function fromPaginateRows(Repository $paginate): array
    {
        return self::fromRows(PaginationRows::fromRepository($paginate));
    }

    /**
     * @param array<array-key, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: OutputRow::requirePositiveInt($row, 'id'),
            name: OutputRow::requireString($row, 'name'),
            price: OutputRow::requireNonnegativeInt($row, 'price'),
            presetId: OutputRow::requireNullablePositiveInt($row, 'preset_id'),
        );
    }

    /**
     * @param  list<array<array-key, mixed>> $rows
     * @return list<self>
     */
    public static function fromRows(array $rows): array
    {
        return array_map(self::fromRow(...), $rows);
    }

    /**
     * @return ProductData
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'id'        => $this->id,
            'name'      => $this->name,
            'price'     => $this->price,
            'preset_id' => $this->presetId,
        ];
    }
}
