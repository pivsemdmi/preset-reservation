<?php

declare(strict_types=1);

namespace App\Output\Controllers\Api;

/**
 * @template-covariant TItem of array<string, mixed>
 * @phpstan-type PageMeta array{
 *     page:        int,
 *     per_page:    int,
 *     total:       int,
 *     total_pages: int,
 * }
 *
 * @implements OutputInterface<array{
 *     data: list<TItem>,
 *     meta: PageMeta,
 * }>
 */
final readonly class PageResponseOutput implements OutputInterface
{
    /**
     * @param list<TItem> $items
     */
    public function __construct(
        private array $items,
        private int $page,
        private int $perPage,
        private int $total,
        private int $totalPages,
    ) {
    }

    /**
     * @return array{
     *     data: list<TItem>,
     *     meta: PageMeta,
     * }
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'data' => $this->items,
            'meta' => [
                'page'        => $this->page,
                'per_page'    => $this->perPage,
                'total'       => $this->total,
                'total_pages' => $this->totalPages,
            ],
        ];
    }
}
