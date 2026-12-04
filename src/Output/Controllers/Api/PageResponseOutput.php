<?php

declare(strict_types=1);

namespace App\Output\Controllers\Api;

use Phalcon\Contracts\Paginator\Repository;

/**
 * @phpstan-type PageItem array<string, mixed>
 * @phpstan-type PageMeta array{
 *     page:        int,
 *     per_page:    int,
 *     total:       int,
 *     total_pages: int,
 * }
 *
 * @implements OutputInterface<array{
 *     data: list<PageItem>,
 *     meta: PageMeta,
 * }>
 */
final readonly class PageResponseOutput implements OutputInterface
{
    /**
     * @param list<PageItem> $items
     */
    private function __construct(
        private array $items,
        private int $page,
        private int $perPage,
        private int $total,
        private int $totalPages,
    ) {
    }

    /**
     * @param list<PageItem> $items
     */
    public static function fromRepository(array $items, Repository $paginate): self
    {
        $page       = $paginate->getCurrent();
        $perPage    = $paginate->getLimit();
        $total      = $paginate->getTotalItems();
        $totalPages = $paginate->getLast();

        return new self(
            items: $items,
            page: $page,
            perPage: $perPage,
            total: $total,
            totalPages: $totalPages,
        );
    }

    /**
     * @return array{
     *     data: list<PageItem>,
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
