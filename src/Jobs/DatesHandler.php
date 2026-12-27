<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Jobs;

use KraftySprouts\AdPlacr\Store\AdStore;
use Teme\Contracts\Cards\CardsChanged;
use Teme\Contracts\Insertions\InsertionsChanged;
use Teme\Contracts\Jobs\JobContext;
use Teme\Contracts\Jobs\JobHandler;

/**
 * Every fifteen minutes: when an ad started or ended since the last look, has the pages that carry ads
 * drawn again. Without it a cached page would keep an ad past its end.
 */
final readonly class DatesHandler implements JobHandler
{
    /** A little over the schedule's own interval, so a run that starts late misses nothing. */
    private const int LOOK_BACK = 1200;

    public function __construct(private InsertionsChanged $insertions, private CardsChanged $cards) {}

    public function handle(JobContext $context): void
    {
        if (! AdStore::changedBetween(time() - self::LOOK_BACK, time())) {
            $context->summary('No ad started or ended.');

            return;
        }

        $this->insertions->notify();

        if (AdStore::hasCards()) {
            $this->cards->notify();
        }

        $context->summary('An ad started or ended, so the pages that carry ads are drawn again.');
    }
}
