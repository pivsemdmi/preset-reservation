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
     * @param  array<array-key, mixed> $row
     * @return positive-int|null
     */
    public static function requireNullablePositiveInt(array $row, string $key): ?int
    {
        if (!array_key_exists($key, $row)) {
            throw new \LogicException("Expected field '{$key}'.");
        }

        $value = $row[$key];

        if ($value !== null && (!is_int($value) || $value < 1)) {
            throw new \LogicException("Expected a positive integer or null for '{$key}'.");
        }

        return $value;
    }

    /**
     * @param  array<array-key, mixed> $row
     * @return positive-int
     */
    public static function requirePositiveInt(array $row, string $key): int
    {
        $value = $row[$key] ?? null;

        if (!is_int($value) || $value < 1) {
            throw new \LogicException("Expected a positive integer for '{$key}'.");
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
