<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Jobs;

use DateTimeZone;
use KraftySprouts\AdPlacr\AdPlacr;
use KraftySprouts\AdPlacr\Settings\OldSlots;
use KraftySprouts\AdPlacr\Store\AdStore;
use Teme\Contracts\Insertions\InsertionsChanged;
use Teme\Contracts\Jobs\JobContext;
use Teme\Contracts\Jobs\JobHandler;
use Teme\Contracts\Settings\SettingsReader;
use Teme\Contracts\Site\SiteInfo;

/**
 * Brings the ads of 0.2.0, which were settings, into the ads table, once each, with their counts. It runs
 * at the first pass after an update; when there is nothing to bring it does nothing.
 */
final readonly class MoveOldAdsHandler implements JobHandler
{
    public function __construct(
        private SettingsReader $settings,
        private InsertionsChanged $insertions,
        private SiteInfo $site,
    ) {}

    public function handle(JobContext $context): void
    {
        $moved = AdStore::movedSlots();
        $brought = 0;

        foreach (OldSlots::ads($this->settings->group(AdPlacr::GROUP)) as $slot => $old) {
            if (in_array($slot, $moved, true)) {
                continue;
            }

            $name = $old['name'];

            for ($n = 2; AdStore::idNamed($name) !== null; $n++) {
                $name = "{$old['name']} ({$n})";
            }

            AdStore::slotMoved($slot, AdStore::save(null, $name, $old['live'], $old['data'], new DateTimeZone($this->site->timeZone())));
            $brought++;
        }

        if ($brought > 0) {
            // Only articles carried the old ads, so only their pages change.
            $this->insertions->notify();
        }

        $context->summary($brought === 0 ? 'No ads from an older version to bring over.' : "Brought {$brought} ads over from the older version.");
    }
}
