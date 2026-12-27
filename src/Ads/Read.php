<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Ads;

/**
 * Reads stored form values without trusting them: a missing or odd value answers the default, and a
 * number is held inside its limits.
 */
final class Read
{
    /** @param  array<array-key, mixed>  $data */
    public static function text(array $data, string $key, string $default = ''): string
    {
        return is_string($data[$key] ?? null) ? $data[$key] : $default;
    }

    /** @param  array<array-key, mixed>  $data */
    public static function number(array $data, string $key, int $default, int $min, int $max): int
    {
        $value = $data[$key] ?? null;

        return max($min, min($max, is_numeric($value) ? (int) $value : $default));
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @param  non-empty-list<string>  $allowed  the first is the default
     */
    public static function oneOf(array $data, string $key, array $allowed): string
    {
        $value = self::text($data, $key);

        return in_array($value, $allowed, true) ? $value : $allowed[0];
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @param  list<string>  $default
     *
     * @return list<string>
     */
    public static function list(array $data, string $key, array $default = []): array
    {
        return is_array($data[$key] ?? null) ? array_values(array_filter($data[$key], is_string(...))) : $default;
    }

    /**
     * @param  array<array-key, mixed>  $data
     *
     * @return list<string> one for each line that isn't empty
     */
    public static function lines(array $data, string $key): array
    {
        $lines = array_map(trim(...), preg_split('/\R/', self::text($data, $key)) ?: []);

        return array_values(array_filter($lines, static fn (string $line): bool => $line !== ''));
    }
}
