<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Admin;

use Teme\Contracts\Admin\Part;
use Teme\Contracts\Cards\ThemeRegion;
use Teme\Contracts\Cards\ThemeRegions;

/**
 * The part of the Places page about the theme's spaces: every one that takes the Ad card, with its size
 * and the ads in it, so an empty one can be seen.
 */
final readonly class Spaces
{
    /** The most names and values one part holds, as Teme sets it. */
    private const int MOST = 30;

    public function __construct(private ThemeRegions $regions) {}

    /**
     * @param  array<string, array<string, list<string>>>  $placed  the names of the ads, by theme and region
     *
     * @return list<Part>
     */
    public function parts(array $placed): array
    {
        $spaces = $others = [];

        foreach ($this->regions->all() as $region) {
            $theme = $region->region->theme;
            $slug = $region->region->slug;
            $ads = $placed[$theme][$slug] ?? [];
            unset($placed[$theme][$slug]);

            if ($ads === [] && ! in_array('ad', $region->cards, true)) {
                continue;
            }

            $name = self::name($region);
            $name = isset($spaces[$name]) || isset($others[$name]) ? "{$name} ({$slug})" : $name;
            $words = ($ads === [] ? 'Empty' : Words::some($ads)).($region->minWidth === null ? '' : " · on screens from {$region->minWidth} pixels wide");

            // A space with a size is made for ads. Any other, such as a footer, is worth a line only once it holds one.
            if ($ads !== [] || $region->region->size !== null) {
                $spaces[$name] = $words;
            } else {
                $others[$name] = $words;
            }
        }

        $gone = [];

        foreach ($placed as $theme => $regions) {
            foreach ($regions as $slug => $ads) {
                $gone["{$slug} ({$theme})"] = Words::some($ads);
            }
        }

        return [
            ...($spaces === [] && $others === [] ? [Part::nothingYet('No space for ads in your theme', 'The theme your site uses has no space that takes the Ad card. Your rules can still place ads.')] : []),
            ...self::values('Your theme’s ad spaces', $spaces),
            ...($spaces === [] && $others === [] ? [] : [Part::small('To fill or change one, open Structure › Regions, add an Ad card to it, and choose an ad.')]),
            ...($others === [] ? [] : [Part::fold('Other places in your theme that take an ad ('.count($others).')', ...self::values('Made for anything, ads too', $others))]),
            ...self::values('In spaces your theme doesn’t have now', $gone),
        ];
    }

    private static function name(ThemeRegion $region): string
    {
        $size = $region->region->size;

        return ($region->group === null ? '' : "{$region->group}: ").$region->label.($size === null ? '' : ", {$size}");
    }

    /**
     * @param  array<string, string>  $values
     *
     * @return list<Part>
     */
    private static function values(string $title, array $values): array
    {
        return array_map(static fn (array $some): Part => Part::values($title, $some), array_chunk($values, self::MOST, true));
    }
}
