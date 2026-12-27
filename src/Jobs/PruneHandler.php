<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Jobs;

use KraftySprouts\AdPlacr\AdPlacr;
use KraftySprouts\AdPlacr\Ads\Read;
use KraftySprouts\AdPlacr\Stats\Counter;
use Teme\Contracts\Jobs\JobContext;
use Teme\Contracts\Jobs\JobHandler;
use Teme\Contracts\Settings\SettingsReader;

/**
 * The daily job that removes counts older than the time the administrator chose to keep them.
 */
final readonly class PruneHandler implements JobHandler
{
    public function __construct(private SettingsReader $settings) {}

    public function handle(JobContext $context): void
    {
        $days = Read::number($this->settings->group(AdPlacr::GROUP), 'retention_days', 90, 7, 3650);

        Counter::pruneBefore(gmdate('Y-m-d', time() - $days * 86400));
    }
}
