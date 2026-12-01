<?php

declare(strict_types=1);

namespace App\Input\Converter;

use CuyZ\Valinor\Mapper\AsConverter;
use CuyZ\Valinor\Mapper\Tree\Message\ErrorMessage;
use CuyZ\Valinor\Mapper\Tree\Message\MessageBuilder;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_PARAMETER)]
#[AsConverter]
final class MapName
{
    /**
     * @throws ErrorMessage&\Throwable
     */
    public function map(string $value): string
    {
        $value = trim($value);

        if (
            $value === ''
            || mb_strlen($value, 'UTF-8') > 255
        ) {
            throw MessageBuilder::newError('Use 1 to 255 characters.')->build();
        }

        return $value;
    }
}
