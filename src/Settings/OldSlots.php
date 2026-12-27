<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Settings;

use KraftySprouts\AdPlacr\Ads\Read;

/**
 * The five numbered ads of 0.2.0, which were settings. They stay declared, under a condition that is never
 * true, only so that MoveOldAdsHandler can read what was saved: a setting that is no longer declared
 * cannot be read. A later version drops them.
 */
final class OldSlots
{
    public const int SLOTS = 5;

    private const array SPOTS = [
        'after_paragraph' => 'after_p', 'before_paragraph' => 'before_p', 'every_paragraphs' => 'every_p',
        'before_heading' => 'before_h', 'after_heading' => 'after_h', 'near_end' => 'near_end',
        'before_content' => 'start', 'after_content' => 'end',
    ];

    /** @return list<array<string, mixed>> */
    public static function declared(string $section): array
    {
        // The narrowest mobile breakpoint is 200, so this never shows.
        $hidden = ['description' => 'Kept from version 0.2.0.', 'section' => $section, 'visibleWhen' => ['mobile_breakpoint' => -1]];
        $settings = [];

        for ($n = 1; $n <= self::SLOTS; $n++) {
            foreach (['name', 'position', 'status', 'alignment', 'types', 'terms', 'languages', 'start', 'end'] as $key) {
                $settings[] = ['key' => "ad{$n}_{$key}", 'type' => 'text', 'label' => "Old ad {$n}: {$key}", 'default' => ''] + $hidden;
            }

            // The defaults 0.2.0 had: a value nobody changed was never saved.
            foreach (['paragraph' => 1, 'repeat_max' => 3, 'heading_level' => 2, 'heading_nth' => 1, 'weight_a' => 1, 'weight_b' => 1] as $key => $default) {
                $settings[] = ['key' => "ad{$n}_{$key}", 'type' => 'number', 'label' => "Old ad {$n}: {$key}", 'default' => $default] + $hidden;
            }

            foreach (['code', 'mobile_code', 'code_b', 'mobile_code_b'] as $key) {
                $settings[] = ['key' => "ad{$n}_{$key}", 'type' => 'code', 'label' => "Old ad {$n}: {$key}", 'default' => '', 'scripts' => true] + $hidden;
            }

            $settings[] = ['key' => "ad{$n}_devices", 'type' => 'multiselect', 'label' => "Old ad {$n}: devices", 'default' => [],
                'options' => ['desktop' => 'Desktop', 'tablet' => 'Tablet', 'mobile' => 'Mobile']] + $hidden;
        }

        return $settings;
    }

    /**
     * The old ads that had any code, as the new form stores them.
     *
     * @param  array<string, mixed>  $settings
     *
     * @return array<int, array{name: string, live: bool, data: array<string, mixed>}> by slot
     */
    public static function ads(array $settings): array
    {
        $ads = [];

        for ($n = 1; $n <= self::SLOTS; $n++) {
            $old = [];

            foreach ($settings as $key => $value) {
                if (str_starts_with((string) $key, "ad{$n}_")) {
                    $old[substr((string) $key, 4)] = $value;
                }
            }

            $versions = array_values(array_filter([
                self::version($old, 'code', 'mobile_code', 'weight_a'),
                self::version($old, 'code_b', 'mobile_code_b', 'weight_b'),
            ]));

            if ($versions !== []) {
                $name = trim(Read::text($old, 'name'));
                $ads[$n] = ['name' => $name === '' ? "Ad {$n}" : mb_substr($name, 0, 110), 'live' => Read::text($old, 'status') === 'active', 'data' => self::data($old, $versions)];
            }
        }

        return $ads;
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  non-empty-list<array<string, mixed>>  $versions
     *
     * @return array<string, mixed>
     */
    private static function data(array $old, array $versions): array
    {
        $terms = ['category' => [], 'tag' => []];

        foreach (self::csv($old, 'terms') as $pair) {
            [$taxonomy, $id] = array_pad(array_map(trim(...), explode(':', $pair, 2)), 2, '');

            if (isset($terms[strtolower($taxonomy)]) && $id !== '') {
                $terms[strtolower($taxonomy)][] = $id;
            }
        }

        $types = array_map(strtolower(...), self::csv($old, 'types'));
        $languages = self::csv($old, 'languages');
        $paragraph = Read::number($old, 'paragraph', 1, 1, 100);
        $heading = Read::number($old, 'heading_nth', 1, 1, 50);

        return [
            'size' => 'any', 'area' => 'article',
            'spot_article' => self::SPOTS[Read::text($old, 'position')] ?? 'after_p',
            'paragraph' => $paragraph, 'count_from' => 'start', 'paragraph_step' => min(50, $paragraph),
            'most' => Read::number($old, 'repeat_max', 3, 1, 10), 'min_length' => 0,
            'heading_level' => Read::number($old, 'heading_level', 2, 1, 6), 'heading_nth' => $heading,
            'limit' => $types !== [] || $languages !== [] || $terms['category'] !== [] || $terms['tag'] !== [],
            'types' => $types, 'languages' => $languages,
            'only_categories' => $terms['category'], 'only_tags' => $terms['tag'],
            'start' => Read::text($old, 'start'), 'end' => Read::text($old, 'end'),
            'devices' => Read::list($old, 'devices') ?: ['desktop', 'tablet', 'mobile'],
            'alignment' => Read::oneOf($old, 'alignment', ['none', 'left', 'center', 'right']),
            'space_above' => 0, 'space_below' => 0,
            ...$versions[0], 'try_versions' => count($versions) > 1, 'others' => array_slice($versions, 1),
        ];
    }

    /**
     * @param  array<string, mixed>  $old
     *
     * @return array<string, mixed>|null null when it had no code
     */
    private static function version(array $old, string $code, string $mobile, string $weight): ?array
    {
        $own = trim(Read::text($old, $mobile)) !== '';

        return ! $own && trim(Read::text($old, $code)) === '' ? null : [
            'code' => Read::text($old, $code), 'own_mobile' => $own, 'mobile_code' => Read::text($old, $mobile),
            'weight' => Read::number($old, $weight, 1, 1, 100),
        ];
    }

    /**
     * @param  array<string, mixed>  $old
     *
     * @return list<string>
     */
    private static function csv(array $old, string $key): array
    {
        return array_values(array_unique(array_filter(array_map(trim(...), explode(',', Read::text($old, $key))), static fn (string $item): bool => $item !== '')));
    }
}
