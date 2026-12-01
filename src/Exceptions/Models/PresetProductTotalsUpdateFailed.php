<?php

declare(strict_types=1);

namespace App\Exceptions\Models;

final class PresetProductTotalsUpdateFailed extends \RuntimeException
{
    /**
     * @param positive-int $presetId
     */
    public static function forPreset(int $presetId): self
    {
        return new self("Could not update product totals for preset {$presetId}.");
    }
}
