<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Ads;

use Teme\Contracts\Insertions\PagePosition;
use Teme\Contracts\Insertions\Position;

/**
 * Turns where an ad was asked to go into the position Teme draws it at, and into words.
 */
final class Placement
{
    /** The kinds of page each choice of list stands for. */
    private const array LISTS = [
        'latest' => ['home', 'latest', 'archive'],
        'terms' => ['term'],
        'people' => ['author', 'date'],
        'search' => ['search'],
    ];

    /** Its position inside an article; null for an ad of another area. */
    public static function inArticle(Ad $ad): ?Position
    {
        $n = $ad->number;

        return match ($ad->spot) {
            'after_p' => $ad->fromEnd ? Position::afterParagraphFromEnd($n, $ad->minLength) : Position::afterParagraph($n, $ad->minLength),
            'before_p' => $ad->fromEnd ? Position::beforeParagraphFromEnd($n, $ad->minLength) : Position::beforeParagraph($n, $ad->minLength),
            'every_p' => Position::everyParagraphs($n, $ad->most, $ad->minLength),
            'before_h' => Position::beforeHeading($ad->headingLevel, $n),
            'after_h' => Position::afterHeading($ad->headingLevel, $n),
            'before_b' => Position::beforeBlock($ad->block, $n),
            'after_b' => Position::afterBlock($ad->block, $n),
            'near_end' => Position::nearEnd(),
            'start' => Position::beforeContent(),
            'end' => Position::afterContent(),
            default => null,
        };
    }

    /**
     * Its position on this kind of page; null where it has none.
     *
     * @param  int  $mobileMax  the widest screen that counts as a phone, for a bar that isn't for phones
     */
    public static function onPage(Ad $ad, string $kind, int $mobileMax): ?PagePosition
    {
        if ($ad->area === 'lists' && ! array_any($ad->lists, static fn (string $list): bool => in_array($kind, self::LISTS[$list] ?? [], true))) {
            return null;
        }

        // Below this width nothing of a fixed ad loads, which hiding it with CSS would not spare a phone.
        $from = in_array('mobile', $ad->devices, true) ? 0 : max(PagePosition::SHOW_FROM_LEAST, $mobileMax + 1);
        $rail = str_starts_with($ad->size, '300x') ? 300 : 160;

        return match ($ad->spot) {
            'after_i' => PagePosition::afterItem($ad->number),
            'every_i' => PagePosition::everyItems($ad->number, $ad->most),
            'bar_bottom' => PagePosition::fixed('bottom', 0, $from),
            'bar_top' => PagePosition::fixed('top', 0, $from),
            'rail_left' => PagePosition::fixed('left', $rail, $from),
            'rail_right' => PagePosition::fixed('right', $rail, $from),
            'top' => PagePosition::bodyStart(),
            'bottom' => PagePosition::bodyEnd(),
            'head' => PagePosition::head(),
            'under_title' => $kind === 'article' ? PagePosition::afterTitle() : null,
            'region' => preg_match('/^[a-z0-9-]{1,64}$/', $ad->region) === 1 ? PagePosition::region($ad->region, $ad->regionSide) : null,
            default => null,
        };
    }

    /**
     * Where the ad goes, in a few words.
     *
     * @param  array<string, mixed>  $data  the form's values
     */
    public static function words(array $data): string
    {
        // Any code will do: the words are about the place, also for an ad whose code isn't pasted yet.
        $ad = Ad::from(0, '', ['versions' => [['code' => '-']]] + $data);

        if ($ad === null) {
            return 'No place chosen';
        }

        $n = $ad->number;
        $end = $ad->fromEnd ? ' from the end' : '';
        $block = ['image' => 'picture'][$ad->block] ?? $ad->block;

        return match ($ad->spot) {
            'after_p' => "After paragraph {$n}{$end}",
            'before_p' => "Before paragraph {$n}{$end}",
            'every_p' => $n === 1 ? 'After every paragraph' : "Every {$n} paragraphs",
            'before_h' => "Before heading {$n} (level {$ad->headingLevel})",
            'after_h' => "After heading {$n} (level {$ad->headingLevel})",
            'before_b' => "Before {$block} {$n}",
            'after_b' => "After {$block} {$n}",
            'near_end' => 'Near the end of articles',
            'start' => 'Before the whole article',
            'end' => 'After the whole article',
            'hand' => 'Placed by hand',
            'after_i' => "In lists, after article {$n}",
            'every_i' => $n === 1 ? 'In lists, after every article' : "In lists, every {$n} articles",
            'bar_bottom' => 'Bar along the bottom',
            'bar_top' => 'Bar along the top',
            'rail_left' => 'Left side of the screen',
            'rail_right' => 'Right side of the screen',
            'top' => 'Top of every page',
            'under_title' => 'Under the article’s title',
            'region' => ucfirst($ad->regionSide).' a theme region',
            'bottom' => 'Bottom of every page',
            default => 'In the page’s head',
        };
    }
}
