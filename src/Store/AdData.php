<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Store;

/**
 * Brings an ad's stored values to the form's present boxes, so that everything else knows only those.
 */
final class AdData
{
    /**
     * 0.3.0 kept every version in one list, `versions`. The first is now the ad's own code, and the rest
     * are the other versions, tried only when there were any.
     *
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    public static function current(array $data): array
    {
        if (! is_array($data['versions'] ?? null)) {
            return $data;
        }

        $versions = array_values(array_filter($data['versions'], is_array(...)));
        $first = array_shift($versions) ?? [];
        unset($data['versions']);

        return $data + $first + ['code' => ''] + ['try_versions' => $versions !== [], 'others' => $versions];
    }
}
