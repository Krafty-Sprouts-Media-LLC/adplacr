<?php

declare(strict_types=1);

use KraftySprouts\AdPlacr\Admin\AdForm;
use KraftySprouts\AdPlacr\Ads\Ad;
use KraftySprouts\AdPlacr\Ads\Look;
use KraftySprouts\AdPlacr\Ads\Renderer;

/**
 * @param  array<string, mixed>  $over
 */
function drawn(array $over = [], Look $look = new Look): string
{
    $ad = ad($over);

    return (new Renderer($look))->render($ad, $ad->versions[0]);
}

it('puts the code in a wrapper that names the ad and version, exactly as written, with only the style that contains it', function (): void {
    expect(drawn(['code' => '<ins class="x" data-y="1"></ins>']))
        ->toBe('<div class="adplacr adplacr-ad-1 adplacr-pos-after_p" data-ad-id="1" data-version-id="a" style="min-width:0;overflow-x:clip;"><div class="adplacr__slot adplacr__slot--all"><ins class="x" data-y="1"></ins></div></div>');
});

it('never lets an ad wider than its place widen the page, aligned or not', function (array $over): void {
    // Not max-width: a theme may give the wrapper the whole width of a phone, wider than the text.
    expect(drawn($over))->toContain('min-width:0;overflow-x:clip;')->not->toContain('style="max-width');
})->with([
    'no alignment' => [['alignment' => 'none']],
    'centered' => [['alignment' => 'center']],
    'by hand' => [['area' => 'hand']],
    'in a list' => [['area' => 'lists']],
    'on every page' => [['area' => 'page', 'spot_page' => 'top']],
]);

it('leaves an aligned ad the whole width of its place, which responsive code measures before an ad is there', function (string $alignment): void {
    // Flex and grid shrink an empty box to nothing, and the code then finds no size that fits.
    expect(drawn(['alignment' => $alignment, 'own_mobile' => true, 'mobile_code' => '<ins>m</ins>']))
        ->toContain('adplacr-align--'.$alignment)->toContain('text-align:-webkit-'.$alignment)
        ->not->toContain('flex')->not->toContain('grid');
})->with(['left', 'center', 'right']);

it('gives an ad stuck to the screen no space above or below, whatever was saved', function (string $spot): void {
    expect(drawn(['area' => 'fixed', 'spot_fixed' => $spot, 'space_above' => 24, 'space_below' => 24]))->not->toContain('margin-top')->not->toContain('margin-bottom');
})->with(['bar_bottom', 'bar_top', 'rail_left', 'rail_right']);

it('offers the space only for an ad that stands among other things', function (): void {
    $fields = array_column(array_merge(...array_column(AdForm::sections(), 'fields')), null, 'key');
    $areas = array_values(array_diff(array_keys(Ad::SPOTS), ['fixed']));

    expect($fields['space_above']['visibleWhen']['area'])->toEqualCanonicalizing($areas)
        ->and($fields['space_below']['visibleWhen'])->toBe($fields['space_above']['visibleWhen']);
});

it('uses no id, since an ad every few paragraphs is on the page several times', function (): void {
    expect(drawn(['spot_article' => 'every_p', 'devices' => ['desktop'], 'alignment' => 'center']))->not->toContain(' id=');
});

it('switches to the code for phones with CSS', function (): void {
    expect(drawn(['code' => 'DESK', 'own_mobile' => true, 'mobile_code' => 'MOB']))
        ->toContain('adplacr__slot--universal">DESK<')->toContain('adplacr__slot--mobile">MOB<')
        ->toContain('@media (max-width:782px){.adplacr-ad-1 .adplacr__slot--universal{display:none!important}')
        ->toContain('@media (min-width:783px){.adplacr-ad-1 .adplacr__slot--mobile{display:none!important}');
});

it('hides the ad on the devices left out, by media query and not by sniffing', function (): void {
    expect(drawn(['devices' => ['desktop', 'tablet']]))->toContain('@media (max-width:782px){.adplacr-ad-1{display:none!important}}')
        ->and(drawn(['devices' => ['desktop', 'mobile']]))->toContain('@media (min-width:783px) and (max-width:1024px){.adplacr-ad-1{')
        ->and(drawn(['devices' => ['mobile']]))->toContain('@media (min-width:1025px){.adplacr-ad-1{');
});

it('adds the label, escaped, the alignment and the space around', function (): void {
    $html = drawn(['alignment' => 'center', 'space_above' => 24, 'space_below' => 8], new Look(label: 'Ads & <b>'));

    expect($html)->toContain('<p class="adplacr__label">Ads &amp; &lt;b&gt;</p>')->toContain('adplacr-align--center')
        ->toContain('style="min-width:0;overflow-x:clip;margin-top:24px;margin-bottom:8px;"');
});

it('gives code for the head as it is, with nothing around it', function (): void {
    expect(drawn(['area' => 'page', 'spot_page' => 'head', 'code' => '<meta name="x" content="y">'], new Look(label: 'Ad', counting: true)))->toBe('<meta name="x" content="y">');
});

it('marks an ad for counting only while counting is on, and writes no script of its own', function (): void {
    expect(drawn([], new Look(counting: true)))->toContain(' data-adplacr-count="1"')->not->toContain('<script')
        ->and(drawn())->not->toContain('data-adplacr-count');
});

it('keeps the tablet width above the phone width', function (): void {
    expect(Look::from(['mobile_breakpoint' => 900, 'tablet_breakpoint' => 500])->tabletMax)->toBe(901)
        ->and(Look::from([])->mobileMax)->toBe(782);
});
