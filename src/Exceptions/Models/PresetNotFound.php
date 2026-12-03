<?php

declare(strict_types=1);

namespace App\Exceptions\Models;

final class PresetNotFound extends \RuntimeException
{
    /**
     * @param positive-int $id
     */
    public static function byId(int $id): self
    {
        return new self("Preset {$id} was not found.");
    }
}
