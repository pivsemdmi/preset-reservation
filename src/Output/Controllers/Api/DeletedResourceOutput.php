<?php

declare(strict_types=1);

namespace App\Output\Controllers\Api;

/**
 * @phpstan-type DeletedResourceData array{
 *     id: positive-int,
 * }
 *
 * @implements OutputInterface<DeletedResourceData>
 */
final readonly class DeletedResourceOutput implements OutputInterface
{
    /**
     * @param positive-int $id
     */
    private function __construct(
        private int $id,
    ) {
    }

    /**
     * @param positive-int $id
     */
    public static function fromValues(int $id): self
    {
        return new self(id: $id);
    }

    /**
     * @return DeletedResourceData
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'id' => $this->id,
        ];
    }
}
