<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Ads;

/**
 * The settings every ad is drawn with: where phones and tablets end, the words above an ad, and whether
 * views and clicks are counted.
 */
final readonly class Look
{
    public function __construct(
        public int $mobileMax = 782,
        public int $tabletMax = 1024,
        public string $label = '',
        public bool $counting = false,
    ) {}

    /** @param  array<string, mixed>  $settings  the plugin's settings group */
    public static function from(array $settings): self
    {
        $mobile = Read::number($settings, 'mobile_breakpoint', 782, 200, 1024);

        return new self(
            $mobile,
            max($mobile + 1, Read::number($settings, 'tablet_breakpoint', 1024, 201, 1600)),
            trim(Read::text($settings, 'label_text')),
            ($settings['analytics_enabled'] ?? false) === true,
        );
    }
}
