<?php

declare(strict_types=1);

namespace App\Output\Controllers\Api;

use App\Output\OutputRow;
use Phalcon\Mvc\Model\ResultsetInterface;

/**
 * @phpstan-type PresetPreviewProductData array{
 *     name:  string,
 *     price: int<0, max>,
 * }
 */
final readonly class PresetPreviewProductOutput
{
    /**
     * @param int<0, max> $price
     */
    private function __construct(
        private string $name,
        private int $price,
    ) {
    }

    /**
     * @param array<array-key, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            name: OutputRow::requireString($row, 'name'),
            price: OutputRow::requireNonnegativeInt($row, 'price'),
        );
    }

    /**
     * @return list<self>
     */
    public static function fromRows(ResultsetInterface $relatedProducts): array
    {
        $products = [];

        foreach ($relatedProducts->toArray() as $row) {
            if (!is_array($row)) {
                throw new \LogicException('Expected a product row.');
            }

            $products[] = self::fromRow($row);
        }

        return $products;
    }

    /**
     * @return PresetPreviewProductData
     */
    public function toArray(): array
    {
        return [
            'name'  => $this->name,
            'price' => $this->price,
        ];
    }
}
