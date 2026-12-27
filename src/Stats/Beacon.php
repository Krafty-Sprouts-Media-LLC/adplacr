<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Stats;

/**
 * Reads the body a visitor's browser sends when an ad is seen or clicked. Anything that is not exactly
 * an impression or a click for an ad's id and version letter is refused.
 */
final class Beacon
{
    /**
     * @return array{event: 'impression'|'click', ad: int, version: string}|null null when the body is not a beacon
     */
    public static function parse(string $body): ?array
    {
        $data = json_decode($body, true);

        if (! is_array($data) || ! is_int($data['ad'] ?? null) || $data['ad'] < 1 || ! is_string($data['version'] ?? null)) {
            return null;
        }

        $event = $data['event'] ?? null;

        if (($event !== 'impression' && $event !== 'click') || preg_match('/\A[a-h]\z/', $data['version']) !== 1) {
            return null;
        }

        return ['event' => $event, 'ad' => $data['ad'], 'version' => $data['version']];
    }
}
