<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Settings;

/**
 * The settings that apply to every ad, as teme-plugin.json declares them. `build/manifest.php` writes them
 * into the manifest, and a test keeps the two equal.
 */
final class Declaration
{
    /** @return list<array<string, mixed>> */
    public static function sections(): array
    {
        return [
            ['id' => 'screens', 'label' => 'Screen sizes', 'description' => 'Everything about one ad is on that ad’s own page.'],
            ['id' => 'statistics', 'label' => 'Statistics'],
            ['id' => 'label', 'label' => 'Label'],
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function settings(): array
    {
        return [
            [
                'key' => 'mobile_breakpoint', 'type' => 'number', 'label' => 'Phones, up to', 'section' => 'screens',
                'description' => 'Screens this wide or narrower are phones, and get an ad’s code for phones.',
                'default' => 782, 'min' => 200, 'max' => 1024, 'unit' => 'px', 'layout' => ['width' => 'half'],
            ],
            [
                'key' => 'tablet_breakpoint', 'type' => 'number', 'label' => 'Tablets, up to', 'section' => 'screens',
                'description' => 'Anything wider is a desktop. Keep it above the phone width.',
                'default' => 1024, 'min' => 201, 'max' => 1600, 'unit' => 'px', 'layout' => ['width' => 'half'],
            ],
            [
                'key' => 'analytics_enabled', 'type' => 'boolean', 'label' => 'Count views and clicks', 'section' => 'statistics',
                'description' => 'Kept on your own site as daily totals. Nothing about who saw an ad.', 'default' => false,
            ],
            [
                'key' => 'retention_days', 'type' => 'select', 'label' => 'Keep them for', 'section' => 'statistics',
                'description' => 'Older counts are removed by themselves.', 'default' => '90',
                'options' => ['30' => '30 days', '60' => '60 days', '90' => '90 days', '180' => '180 days', '365' => '1 year'],
                'visibleWhen' => ['analytics_enabled' => true],
            ],
            [
                'key' => 'label_text', 'type' => 'text', 'label' => 'Words above each ad', 'section' => 'label',
                'description' => 'Leave it empty to show none. Teme labels the ads that are stuck to the screen itself.',
                'default' => 'Advertisement', 'maxLength' => 40,
            ],
            ...OldSlots::declared('screens'),
        ];
    }
}
