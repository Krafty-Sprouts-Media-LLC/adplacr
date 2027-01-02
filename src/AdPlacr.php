<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr;

use KraftySprouts\AdPlacr\Admin\AdsArea;
use KraftySprouts\AdPlacr\Admin\Spaces;
use KraftySprouts\AdPlacr\Ads\Approvals;
use KraftySprouts\AdPlacr\Ads\Look;
use KraftySprouts\AdPlacr\Ads\Placer;
use KraftySprouts\AdPlacr\Cards\AdCard;
use KraftySprouts\AdPlacr\Jobs\DatesHandler;
use KraftySprouts\AdPlacr\Jobs\MoveOldAdsHandler;
use KraftySprouts\AdPlacr\Jobs\PruneHandler;
use KraftySprouts\AdPlacr\Store\AdStore;
use KraftySprouts\AdPlacr\Tools\ListAds;
use KraftySprouts\AdPlacr\Tools\SwitchAd;
use Teme\Contracts\Admin\HasPluginArea;
use Teme\Contracts\Admin\HasPluginPages;
use Teme\Contracts\Admin\PageRequest;
use Teme\Contracts\Cards\CardsChanged;
use Teme\Contracts\Cards\CardsSaved;
use Teme\Contracts\Cards\HasCards;
use Teme\Contracts\Cards\ThemeRegions;
use Teme\Contracts\Hooks\Hooks;
use Teme\Contracts\Insertions\ApprovalStates;
use Teme\Contracts\Insertions\ArticleFacts;
use Teme\Contracts\Insertions\InsertionContributor;
use Teme\Contracts\Insertions\InsertionsChanged;
use Teme\Contracts\Insertions\PageFacts;
use Teme\Contracts\Insertions\PageInsertionContributor;
use Teme\Contracts\Jobs\PluginHasJobs;
use Teme\Contracts\Plugins\ActionAnswer;
use Teme\Contracts\Plugins\Plugin;
use Teme\Contracts\Settings\SettingsReader;
use Teme\Contracts\Site\SiteInfo;
use Teme\Contracts\Tools\HasTools;
use Throwable;

/**
 * The Ad Placr plugin: draws the ads people keep in its area inside articles, around the site and where
 * they put its Ad card, and counts how the ads do. The work is done by the classes it hands Teme.
 */
final readonly class AdPlacr implements HasCards, HasPluginArea, HasPluginPages, HasTools, InsertionContributor, PageInsertionContributor, Plugin, PluginHasJobs
{
    /** The plugin's settings group: `plugin.` and the plugin's code. */
    public const string GROUP = 'plugin.adplacr';

    public function __construct(
        private SettingsReader $settings,
        private SiteInfo $site,
        private InsertionsChanged $insertionsChanged,
        private CardsChanged $cardsChanged,
        private ThemeRegions $themeRegions,
        private ApprovalStates $approvalStates,
    ) {}

    public function register(Hooks $hooks): void
    {
        // Remembers where the Ad card was put, for the Places page.
        $hooks->on(CardsSaved::class, static function (CardsSaved $saved): void {
            AdStore::cardsGone($saved->itemId, $saved->removed);

            foreach ($saved->cards as $card) {
                $ad = $card->values['ad'] ?? null;

                if (is_string($ad) && AdStore::find($ad) !== null) {
                    AdStore::cardPlaced($saved->itemId, $card->id, (int) $ad, $saved->region, $saved->theme);
                } else {
                    AdStore::cardsGone($saved->itemId, [$card->id]);
                }
            }
        });
    }

    public function jobs(): array
    {
        return [
            'prune' => new PruneHandler($this->settings),
            'dates' => new DatesHandler($this->insertionsChanged, $this->cardsChanged),
            'move-old-ads' => new MoveOldAdsHandler($this->settings, $this->insertionsChanged, $this->site),
        ];
    }

    public function cards(): array
    {
        return ['ad' => new AdCard($this->look(...))];
    }

    public function pluginArea(): AdsArea
    {
        return new AdsArea($this->site, $this->cardsChanged, new Spaces($this->themeRegions), new Approvals($this->approvalStates));
    }

    public function tools(): array
    {
        return [
            'list-ads' => new ListAds($this->pluginArea(), $this->site),
            'switch-ad' => new SwitchAd($this->insertionsChanged, $this->cardsChanged),
        ];
    }

    public function precedence(): string
    {
        return 'plugin';
    }

    public function insertions(ArticleFacts $article): array
    {
        try {
            return Placer::article(AdStore::showing(['article']), $this->look(), $article);
        } catch (Throwable) {
            // An ad is never worth a broken article: if anything goes wrong, the article is drawn without ads.
            return [];
        }
    }

    public function pageInsertions(PageFacts $page): array
    {
        try {
            $look = $this->look();
            $ads = Placer::page(AdStore::showing(['lists', 'fixed', 'page']), $look, $page);

            // An article's own ads are given apart, in insertions(), and can't bring the script themselves on Teme 4.
            $counts = $look->counting && ($ads !== [] || ($page->kind === 'article' && AdStore::showing(['article']) !== []));

            return $counts ? [...$ads, ...Placer::counting($look)] : $ads;
        } catch (Throwable) {
            return [];
        }
    }

    /** What the sketch beside an ad's place needs: the other ads, to warn when two share a spot. */
    public function pageProps(string $page, PageRequest $request): array
    {
        return $page !== 'place-sketch' ? [] : ['ads' => array_map(
            static fn (object $ad): array => ['name' => $ad->name, 'live' => $ad->live, 'data' => array_diff_key($ad->data, ['code' => 0, 'mobile_code' => 0, 'others' => 0, 'note' => 0])],
            array_slice(AdStore::all(), 0, 200),
        )];
    }

    public function pageAct(string $page, string $action, array $input, PageRequest $request): ActionAnswer
    {
        return ActionAnswer::refused('There is nothing to do here.');
    }

    private function look(): Look
    {
        return Look::from($this->settings->group(self::GROUP));
    }
}
