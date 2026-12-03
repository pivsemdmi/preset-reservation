<?php

declare(strict_types=1);

namespace App\Exceptions\Models;

final class PresetProductsReleaseFailed extends \RuntimeException
{
    /**
     * @param positive-int $presetId
     */
    public static function forPreset(int $presetId): self
    {
        return new self("Could not release products of preset {$presetId}.");
    }
}
