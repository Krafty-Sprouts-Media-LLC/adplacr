<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Stats;

use KraftySprouts\AdPlacr\AdPlacr;
use KraftySprouts\AdPlacr\Ads\Look;
use KraftySprouts\AdPlacr\Ads\Version;
use KraftySprouts\AdPlacr\Store\AdStore;
use Teme\Contracts\Routes\PublicRequest;
use Teme\Contracts\Routes\PublicResponse;
use Teme\Contracts\Routes\PublicRoute;
use Teme\Contracts\Settings\SettingsReader;

/**
 * POST /adplacr/track: adds one view or click to today's count. It answers 204 and counts nothing unless
 * counting is on and the ad is showing with that version, so a stranger cannot make up rows.
 */
final readonly class TrackRoute implements PublicRoute
{
    public function __construct(private SettingsReader $settings) {}

    public function handle(PublicRequest $request): PublicResponse
    {
        $beacon = Beacon::parse($request->rawBody);

        if ($beacon === null) {
            return new PublicResponse(400, 'text/plain; charset=UTF-8', 'Not a beacon.');
        }

        if (Look::from($this->settings->group(AdPlacr::GROUP))->counting && $this->showing($beacon['ad'], $beacon['version'])) {
            Counter::record($beacon['event'], $beacon['ad'], $beacon['version'], gmdate('Y-m-d'));
        }

        return new PublicResponse(204, 'text/plain; charset=UTF-8', '');
    }

    private function showing(int $adId, string $version): bool
    {
        return array_any(AdStore::showingOne($adId)->versions ?? [], static fn (Version $one): bool => $one->id === $version);
    }
}
