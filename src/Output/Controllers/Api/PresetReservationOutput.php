<?php

declare(strict_types=1);

namespace App\Output\Controllers\Api;

use App\Models\Presets;

/**
 * @phpstan-type PresetReservationData array{
 *     id:     positive-int,
 *     status: Presets::STATUS_RESERVED,
 * }
 *
 * @implements OutputInterface<PresetReservationData>
 */
final readonly class PresetReservationOutput implements OutputInterface
{
    /**
     * @param positive-int             $id
     * @param Presets::STATUS_RESERVED $status
     */
    private function __construct(
        private int $id,
        private string $status,
    ) {
    }

    /**
     * @param positive-int             $id
     * @param Presets::STATUS_RESERVED $status
     */
    public static function fromValues(int $id, string $status): self
    {
        return new self(id: $id, status: $status);
    }

    /**
     * @return PresetReservationData
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'id'     => $this->id,
            'status' => $this->status,
        ];
    }
}
