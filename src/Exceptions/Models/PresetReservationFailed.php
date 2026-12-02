<?php

declare(strict_types=1);

namespace App\Exceptions\Models;

final class PresetReservationFailed extends \RuntimeException
{
    public static function reserveFailed(): self
    {
        return new self('Could not reserve preset.');
    }
}
