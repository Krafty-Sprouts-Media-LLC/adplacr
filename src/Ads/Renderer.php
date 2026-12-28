<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Ads;

/**
 * Builds the markup of one ad: a wrapper that names the ad and version, its code (twice when phones have
 * their own), and a small style block that switches by screen width. Nothing here looks at the visitor's
 * browser, so a cached page is right for everyone.
 */
final readonly class Renderer
{
    private const string SLOT_VISIBLE = 'display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;width:100%!important;box-sizing:border-box!important;';

    private const string ALIGN_CSS = '.adplacr-align{display:flex;width:100%}.adplacr-align--left{justify-content:flex-start}'
        .'.adplacr-align--center{justify-content:center}.adplacr-align--right{justify-content:flex-end}'
        .'.adplacr-align>.adplacr__slot{max-width:100%}';

    /**
     * Keeps an ad wider than its place from widening the page. `clip`, since `hidden` would stop an ad that
     * stays in view while scrolling; no `max-width`, so a theme can still give the ad a phone's whole width.
     */
    private const string CONTAIN = 'min-width:0;overflow-x:clip;';

    private const string LABEL_CSS = '.adplacr__label{margin:0 0 4px;font-size:11px;line-height:1.4;text-align:center;opacity:.7}';

    public function __construct(private Look $look) {}

    /**
     * The ad code is returned exactly as written: Teme cleans every insertion after the plugin hands it
     * over, so the plugin does not escape or filter it itself.
     *
     * @param  bool  $labelled  false where Teme draws a label of its own, as on a fixed ad
     */
    public function render(Ad $ad, Version $version, bool $labelled = true): string
    {
        // What goes in the head is never seen, so it is the code alone.
        if ($ad->spot === 'head') {
            return $version->code;
        }

        $hasMobile = trim($version->mobileCode) !== '';
        $inner = $hasMobile
            ? '<div class="adplacr__slot adplacr__slot--universal">'.$version->code.'</div>'
                .'<div class="adplacr__slot adplacr__slot--mobile">'.$version->mobileCode.'</div>'
            : '<div class="adplacr__slot adplacr__slot--all">'.$version->code.'</div>';

        // By class, not id: an ad every few paragraphs is on the page several times.
        $css = $this->css('.adplacr-ad-'.$ad->id, $ad->devices, $hasMobile);

        if ($ad->alignment !== 'none') {
            $inner = '<div class="adplacr-align adplacr-align--'.$ad->alignment.'">'.$inner.'</div>';
            $css .= self::ALIGN_CSS;
        }

        if ($labelled && $this->look->label !== '') {
            $inner = '<p class="adplacr__label">'.htmlspecialchars($this->look->label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</p>'.$inner;
            $css .= self::LABEL_CSS;
        }

        // Teme contains what is stuck to the screen itself.
        $style = ($ad->area === 'fixed' ? '' : self::CONTAIN).($ad->spaceAbove > 0 ? 'margin-top:'.$ad->spaceAbove.'px;' : '').($ad->spaceBelow > 0 ? 'margin-bottom:'.$ad->spaceBelow.'px;' : '');

        return ($css !== '' ? '<style>'.$css.'</style>' : '')
            .'<div class="adplacr adplacr-ad-'.$ad->id.' adplacr-pos-'.$ad->spot.'" data-ad-id="'.$ad->id.'" data-version-id="'.$version->id.'"'
            .($style !== '' ? ' style="'.$style.'"' : '').'>'.$inner.'</div>'
            .($this->look->counting ? '<script src="/adplacr/tracking.js" defer></script>' : '');
    }

    /**
     * @param  list<string>  $devices
     */
    private function css(string $selector, array $devices, bool $hasMobile): string
    {
        $css = '';
        $mobile = $this->look->mobileMax;
        $tablet = $this->look->tabletMax;

        if ($hasMobile) {
            $css .= '@media (max-width:'.$mobile.'px){'.$selector.' .adplacr__slot--universal{display:none!important}'
                .$selector.' .adplacr__slot--mobile{'.self::SLOT_VISIBLE.'}}'
                .'@media (min-width:'.($mobile + 1).'px){'.$selector.' .adplacr__slot--mobile{display:none!important}}';
        }

        if (! in_array('mobile', $devices, true)) {
            $css .= '@media (max-width:'.$mobile.'px){'.$selector.'{display:none!important}}';
        }

        if (! in_array('tablet', $devices, true)) {
            $css .= '@media (min-width:'.($mobile + 1).'px) and (max-width:'.$tablet.'px){'.$selector.'{display:none!important}}';
        }

        if (! in_array('desktop', $devices, true)) {
            $css .= '@media (min-width:'.($tablet + 1).'px){'.$selector.'{display:none!important}}';
        }

        return $css;
    }
}
