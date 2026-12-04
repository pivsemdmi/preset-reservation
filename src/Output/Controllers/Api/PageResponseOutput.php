<?php

declare(strict_types=1);

namespace App\Output\Controllers\Api;

use Phalcon\Contracts\Paginator\Repository;

/**
 * @phpstan-type PageItem array<string, mixed>
 * @phpstan-type PageMeta array{
 *     page:        positive-int,
 *     per_page:    positive-int,
 *     total:       int<0, max>,
 *     total_pages: int<0, max>,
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
     * @param positive-int   $page
     * @param positive-int   $perPage
     * @param int<0, max>    $total
     * @param int<0, max>    $totalPages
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
     * @param list<OutputInterface<PageItem>> $items
     */
    public static function fromRepository(array $items, Repository $paginate): self
    {
        $page       = $paginate->getCurrent();
        $perPage    = $paginate->getLimit();
        $total      = $paginate->getTotalItems();
        $totalPages = $paginate->getLast();

        if ($page < 1) {
            throw new \LogicException('Expected a positive page number.');
        }

        if ($perPage < 1) {
            throw new \LogicException('Expected a positive page size.');
        }

        if ($total < 0) {
            throw new \LogicException('Expected a nonnegative item count.');
        }

        if ($totalPages < 0) {
            throw new \LogicException('Expected a nonnegative page count.');
        }

        return new self(
            items: array_map(
                static fn (OutputInterface $item): array => $item->toArray(),
                $items,
            ),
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
