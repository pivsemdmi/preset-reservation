<?php

declare(strict_types=1);

namespace App\Exceptions\Controllers;

use RuntimeException;

final class PageOutOfRange extends RuntimeException
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function forPage(int $page): self
    {
        return new self("Page $page is out of range.");
    }
}
