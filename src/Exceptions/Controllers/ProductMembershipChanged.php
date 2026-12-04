<?php

declare(strict_types=1);

namespace App\Exceptions\Controllers;

use App\Exceptions\Models\ProductAlreadyAssigned;
use App\Exceptions\Models\ProductPresetMismatch;

final class ProductMembershipChanged extends \RuntimeException
{
    public static function fromProductAlreadyAssigned(ProductAlreadyAssigned $exception): self
    {
        return new self(previous: $exception);
    }

    public static function fromProductPresetMismatch(ProductPresetMismatch $exception): self
    {
        return new self(previous: $exception);
    }
}
