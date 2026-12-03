<?php

declare(strict_types=1);

namespace App\Exceptions\Models;

final class PresetCreationFailed extends \RuntimeException
{
    public static function createFailed(): self
    {
        return new self('Could not create preset.');
    }
}
