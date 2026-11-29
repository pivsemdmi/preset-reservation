<?php

declare(strict_types=1);

namespace App\Input\Converter;

use Attribute;
use CuyZ\Valinor\Mapper\AsConverter;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
#[AsConverter]
final class MapQueryInteger
{
    /**
     * @template T of int
     * @param  callable(false|int): T $next
     * @return T
     */
    public function map(string $value, callable $next): int
    {
        return $next(filter_var($value, FILTER_VALIDATE_INT));
    }
}
