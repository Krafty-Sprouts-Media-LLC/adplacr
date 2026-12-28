<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Ads;

/**
 * One ad that has something to show: its versions, where it goes, how it looks and its rules.
 * Built by Ad::from() from what the form saved; an ad that could not be drawn is never built.
 */
final readonly class Ad
{
    /** The spots of each area, by the value stored; the first of each is its default. */
    public const array SPOTS = [
        'article' => ['after_p', 'before_p', 'every_p', 'before_h', 'after_h', 'before_b', 'after_b', 'near_end', 'start', 'end'],
        'hand' => ['hand'],
        'lists' => ['after_i', 'every_i'],
        'fixed' => ['bar_bottom', 'bar_top', 'rail_left', 'rail_right'],
        'page' => ['top', 'under_title', 'region', 'bottom', 'head'],
    ];

    public const array DEVICES = ['desktop', 'tablet', 'mobile'];

    public const array BLOCKS = ['image', 'gallery', 'video', 'list', 'table', 'quote'];

    public const int MOST_VERSIONS = 8;

    /** The furthest paragraph, heading or block an ad may name. Teme has no limit; this only stops a slip of the keys. */
    public const int FURTHEST = 10000;

    /**
     * @param  list<Version>  $versions  at least one
     * @param  list<string>  $devices  at least one of DEVICES
     * @param  list<string>  $lists  the kinds of list, for the area `lists`
     */
    private function __construct(
        public int $id,
        public string $name,
        public string $area,
        public string $spot,
        public int $number,
        public int $most,
        public int $headingLevel,
        public string $block,
        public bool $fromEnd,
        public int $minLength,
        public array $lists,
        public string $region,
        public string $regionSide,
        public string $size,
        public array $versions,
        public string $alignment,
        public int $spaceAbove,
        public int $spaceBelow,
        public array $devices,
        public Rules $rules,
    ) {}

    /**
     * @param  array<string, mixed>  $data  the form's values, as stored
     *
     * @return self|null null when it has no code, or a place this version doesn't know
     */
    public static function from(int $id, string $name, array $data): ?self
    {
        $area = Read::text($data, 'area', 'article');
        $spots = self::SPOTS[$area] ?? null;
        $versions = self::versions($data);

        if ($spots === null || $versions === []) {
            return null;
        }

        $spot = count($spots) === 1 ? $spots[0] : Read::text($data, "spot_{$area}", $spots[0]);

        if (! in_array($spot, $spots, true)) {
            return null;
        }

        $devices = array_values(array_intersect(self::DEVICES, Read::list($data, 'devices')));

        return new self(
            id: $id,
            name: $name,
            area: $area,
            spot: $spot,
            number: self::numberFor($spot, $data),
            most: $area === 'lists' ? Read::number($data, 'most_items', 3, 1, 5) : Read::number($data, 'most', 3, 1, 10),
            headingLevel: Read::number($data, 'heading_level', 2, 1, 6),
            block: Read::oneOf($data, 'block', self::BLOCKS),
            fromEnd: Read::text($data, 'count_from', 'start') === 'end',
            minLength: Read::number($data, 'min_length', 0, 0, 1000),
            lists: Read::list($data, 'lists', ['latest', 'terms', 'people']),
            region: Read::text($data, 'region'),
            regionSide: Read::oneOf($data, 'region_side', ['after', 'before']),
            size: Read::text($data, 'size') === 'any' ? '' : Read::text($data, 'size'),
            versions: $versions,
            alignment: Read::oneOf($data, 'alignment', ['none', 'left', 'center', 'right']),
            // Stuck to the screen, space would only make the bar taller and cut the ad off, so a saved one is left out.
            spaceAbove: $area === 'fixed' ? 0 : Read::number($data, 'space_above', 0, 0, 200),
            spaceBelow: $area === 'fixed' ? 0 : Read::number($data, 'space_below', 0, 0, 200),
            devices: $devices === [] ? self::DEVICES : $devices,
            rules: Rules::from($data),
        );
    }

    /**
     * Whether the values hold any ad code, so the ad may be turned on.
     *
     * @param  array<string, mixed>  $data
     */
    public static function hasCode(array $data): bool
    {
        return self::versions($data) !== [];
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @return list<Version> those with code; a version keeps its letter when one before it has none
     */
    private static function versions(array $data): array
    {
        $versions = [];
        $others = ($data['try_versions'] ?? false) === true && is_array($data['others'] ?? null) ? array_values($data['others']) : [];

        // The ad's own code is version a; each other one keeps its letter, for its statistics.
        foreach (array_slice([$data, ...$others], 0, self::MOST_VERSIONS) as $at => $item) {
            $item = is_array($item) ? $item : [];
            $code = Read::text($item, 'code');
            $mobile = ($item['own_mobile'] ?? false) === true ? Read::text($item, 'mobile_code') : '';

            if (trim($code) !== '' || trim($mobile) !== '') {
                $versions[] = new Version(chr(ord('a') + $at), $code, $mobile, Read::number($item, 'weight', 50, 1, 100));
            }
        }

        return $versions;
    }

    /**
     * The one number a spot counts by. Each kind has a box of its own on the form, so changing the spot
     * never carries a paragraph's number over to a heading.
     *
     * @param  array<string, mixed>  $data
     */
    private static function numberFor(string $spot, array $data): int
    {
        return match ($spot) {
            'after_p', 'before_p' => Read::number($data, 'paragraph', 2, 1, self::FURTHEST),
            'every_p' => Read::number($data, 'paragraph_step', 4, 1, self::FURTHEST),
            'before_h', 'after_h' => Read::number($data, 'heading_nth', 1, 1, self::FURTHEST),
            'before_b', 'after_b' => Read::number($data, 'block_nth', 1, 1, self::FURTHEST),
            'after_i' => Read::number($data, 'item', 4, 1, 100),
            'every_i' => Read::number($data, 'item_step', 5, 1, 50),
            default => 1,
        };
    }
}
