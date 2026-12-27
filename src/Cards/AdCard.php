<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Cards;

use KraftySprouts\AdPlacr\Ads\Chooser;
use KraftySprouts\AdPlacr\Ads\Look;
use KraftySprouts\AdPlacr\Ads\Read;
use KraftySprouts\AdPlacr\Ads\Renderer;
use KraftySprouts\AdPlacr\Store\AdStore;
use Teme\Contracts\Cards\CardChoice;
use Teme\Contracts\Cards\CardInstance;
use Teme\Contracts\Cards\CardRegion;
use Teme\Contracts\Cards\OffersCardChoices;
use Teme\Contracts\Cards\PluginCard;

/**
 * The Ad card: one ad, put by hand in a theme's region or in an article. It draws nothing for an ad that
 * is off, out of its dates or deleted. The ad's own rules don't count: a person chose this place.
 */
final readonly class AdCard implements OffersCardChoices, PluginCard
{
    /** @param  callable(): Look  $look  asked only when an ad is drawn */
    public function __construct(private mixed $look) {}

    public function render(CardInstance $card): string
    {
        $id = Read::text($card->values, 'ad');
        $ad = ctype_digit($id) && strlen($id) < 19 ? AdStore::showingOne((int) $id) : null;

        // Code for the head has nothing to show where a card stands.
        if ($ad === null || $ad->spot === 'head') {
            return '';
        }

        return (new Renderer(($this->look)()))->render($ad, Chooser::choose($ad));
    }

    public function choices(string $field, CardRegion $region, string $search = ''): array
    {
        $choices = [];

        foreach (AdStore::all($search) as $ad) {
            $size = Read::text($ad->data, 'size');
            $size = $size === 'any' ? '' : $size;
            $fits = $region->size === null ? null : $size === '' || $size === $region->size;
            $hint = implode(', ', array_filter([$size, $ad->live ? '' : 'off']));
            $choices[] = new CardChoice((string) $ad->id, $ad->name, $hint === '' ? null : $hint, $fits);
        }

        // One of exactly the region's size, then one that fits anywhere, then the rest; by name within each.
        $rank = static fn (CardChoice $one): int => match (true) {
            $region->size !== null && str_contains((string) $one->hint, $region->size) => 0,
            $one->fits === true => 1,
            default => 2,
        };
        usort($choices, static fn (CardChoice $a, CardChoice $b): int => $rank($a) <=> $rank($b));

        return array_slice($choices, 0, 50);
    }
}
