<?php

declare(strict_types=1);

namespace App\Exceptions\Models;

final class PresetProductTotalPriceUpdateFailed extends \RuntimeException
{
    /**
     * @param positive-int $presetId
     */
    public static function forPreset(int $presetId): self
    {
        return new self("Could not update the total product price for preset {$presetId}.");
    }
}
