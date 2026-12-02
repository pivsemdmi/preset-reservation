<?php

declare(strict_types=1);

namespace App\Output\Controllers\Api;

/**
 * @template-covariant TArray of array<string, mixed>
 */
interface OutputInterface
{
    /**
     * @return TArray
     */
    public function toArray(): array;
}
