<?php

declare(strict_types=1);

use KraftySprouts\AdPlacr\Ads\Look;
use KraftySprouts\AdPlacr\Ads\Placer;

it('draws an article\'s ads, each under a key of its own, and leaves the others out', function (): void {
    $ads = [ad(id: 1), ad(['spot_article' => 'end'], 2), ad(['area' => 'fixed'], 3), ad(['limit' => true, 'types' => ['page']], 4)];

    expect(array_map(fn ($i) => $i->key, Placer::article($ads, new Look, article())))->toBe(['adplacr.ad-1', 'adplacr.ad-2']);
});

it('draws a page\'s ads where their rules allow', function (): void {
    $ads = [ad(id: 1), ad(['area' => 'fixed'], 2), ad(['area' => 'page', 'spot_page' => 'top', 'limit' => true, 'only_categories' => ['a']], 3)];
    $keys = fn (array $terms): array => array_map(fn ($i) => $i->key, Placer::page($ads, new Look, pageOf('term', $terms)));

    expect($keys([]))->toBe(['adplacr.page-2'])->and($keys(['category' => ['a']]))->toBe(['adplacr.page-2', 'adplacr.page-3']);
});

it('leaves the label of a fixed ad to Teme, which draws one', function (): void {
    $look = new Look(label: 'Advertisement');

    expect(Placer::page([ad(['area' => 'fixed'])], $look, pageOf('home'))[0]->html)->not->toContain('Advertisement')
        ->and(Placer::page([ad(['area' => 'page'])], $look, pageOf('home'))[0]->html)->toContain('Advertisement');
});

it('draws the version the roll picks', function (): void {
    $ads = [ad(['code' => 'VERSION-A', 'weight' => 1, 'try_versions' => true, 'others' => [['code' => 'VERSION-B', 'weight' => 1]]])];

    expect(Placer::article($ads, new Look, article(), fn (int $max): int => 0)[0]->html)->toContain('VERSION-A')->toContain('data-version-id="a"')
        ->and(Placer::article($ads, new Look, article(), fn (int $max): int => 1)[0]->html)->toContain('VERSION-B')->toContain('data-version-id="b"');
});
