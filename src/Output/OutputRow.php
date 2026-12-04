<?php

declare(strict_types=1);

namespace App\Output;

final class OutputRow
{
    /**
     * @param  array<array-key, mixed> $row
     * @return int<0, max>
     */
    public static function requireNonnegativeInt(array $row, string $key): int
    {
        $value = $row[$key] ?? null;

        if (!is_int($value) || $value < 0) {
            throw new \LogicException("Expected a nonnegative integer for '{$key}'.");
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $row
     */
    public static function requireString(array $row, string $key): string
    {
        $value = $row[$key] ?? null;

        if (!is_string($value)) {
            throw new \LogicException("Expected a string for '{$key}'.");
        }

        return $value;
    }
}
