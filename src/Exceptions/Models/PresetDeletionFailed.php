<?php

declare(strict_types=1);

namespace App\Exceptions\Models;

final class PresetDeletionFailed extends \RuntimeException
{
    public static function deleteFailed(): self
    {
        return new self('Could not delete preset.');
    }
}
