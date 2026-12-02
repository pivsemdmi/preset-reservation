<?php

declare(strict_types=1);

namespace App\Output\Controllers\Api;

/**
 * @template-covariant TItemArray of array<string, mixed>
 *
 * @implements OutputInterface<array{
 *     data: TItemArray,
 * }>
 */
final readonly class ItemResponseOutput implements OutputInterface
{
    /**
     * @param OutputInterface<TItemArray> $item
     */
    public function __construct(
        private OutputInterface $item,
    ) {
    }

    /**
     * @return array{
     *     data: TItemArray,
     * }
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'data' => $this->item->toArray(),
        ];
    }
}
