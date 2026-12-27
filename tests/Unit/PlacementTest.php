<?php

declare(strict_types=1);

use KraftySprouts\AdPlacr\Ads\Ad;
use KraftySprouts\AdPlacr\Ads\Placement;
use Teme\Contracts\Insertions\PagePosition;
use Teme\Contracts\Insertions\Position;

it('has a position for every spot it offers, on the kind of page it is for', function (): void {
    foreach (Ad::SPOTS as $area => $spots) {
        foreach ($spots as $spot) {
            $ad = ad(['area' => $area, "spot_{$area}" => $spot, 'region' => 'after-content']);
            $inArticle = Placement::inArticle($ad);
            $onPage = Placement::onPage($ad, $area === 'lists' ? 'home' : 'article', 782);

            expect($inArticle !== null)->toBe($area === 'article', $spot)
                ->and($onPage !== null)->toBe(in_array($area, ['lists', 'fixed', 'page'], true), $spot)
                ->and(Placement::words(['area' => $area, "spot_{$area}" => $spot]))->not->toBe('No place chosen');
        }
    }
});

it('counts paragraphs from either end, and passes over short ones', function (): void {
    $start = Placement::inArticle(ad(['paragraph' => 3, 'min_length' => 60]));
    $end = Placement::inArticle(ad(['paragraph' => 1, 'count_from' => 'end']));

    expect($start?->kind)->toBe(Position::AFTER_PARAGRAPH)->and($start?->args)->toBe(['n' => 3, 'min' => 60])
        ->and($end?->kind)->toBe(Position::AFTER_PARAGRAPH_FROM_END)->and($end?->args)->toMatchArray(['n' => 1]);
});

it('goes before or after the nth block of a kind', function (): void {
    $at = Placement::inArticle(ad(['spot_article' => 'after_b', 'block' => 'table', 'block_nth' => 2]));

    expect($at?->kind)->toBe(Position::AFTER_BLOCK)->and($at?->args)->toMatchArray(['type' => 'table', 'nth' => 2]);
});

it('shows between list items only on the lists chosen', function (): void {
    $ad = ad(['area' => 'lists', 'spot_lists' => 'after_i', 'item' => 3, 'lists' => ['terms']]);

    expect(Placement::onPage($ad, 'term', 782)?->args)->toBe(['n' => 3])
        ->and(Placement::onPage($ad, 'home', 782))->toBeNull()
        ->and(Placement::onPage($ad, 'search', 782))->toBeNull();
});

it('loads nothing of a fixed ad on a phone when phones are left out', function (): void {
    $bar = ad(['area' => 'fixed', 'spot_fixed' => 'bar_bottom', 'devices' => ['desktop']]);
    $rail = ad(['area' => 'fixed', 'spot_fixed' => 'rail_left', 'size' => '300x600']);

    expect(Placement::onPage($bar, 'home', 782)?->args)->toMatchArray(['edge' => 'bottom', 'minWidth' => 783])
        ->and(Placement::onPage($rail, 'home', 782)?->args)->toMatchArray(['edge' => 'left', 'width' => 300, 'minWidth' => 0]);
});

it('draws under the title only on an article, and next to a region only when one is named', function (): void {
    expect(Placement::onPage(ad(['area' => 'page', 'spot_page' => 'under_title']), 'home', 782))->toBeNull()
        ->and(Placement::onPage(ad(['area' => 'page', 'spot_page' => 'region', 'region' => '']), 'home', 782))->toBeNull()
        ->and(Placement::onPage(ad(['area' => 'page', 'spot_page' => 'region', 'region' => 'beside', 'region_side' => 'before']), 'home', 782)?->args)->toBe(['slug' => 'beside', 'where' => 'before']);
});

it('says where an ad goes, also before its code is pasted', function (): void {
    expect(Placement::words(['area' => 'article', 'spot_article' => 'after_b', 'block' => 'image', 'block_nth' => 2, 'versions' => []]))->toBe('After picture 2')
        ->and(Placement::words(['area' => 'moon']))->toBe('No place chosen');
});

it('keeps Teme\'s own limit on ads in a list', function (): void {
    expect(Placement::onPage(ad(['area' => 'lists', 'spot_lists' => 'every_i', 'item_step' => 2, 'most_items' => 10]), 'home', 782)?->args)
        ->toBe(['n' => 2, 'max' => PagePosition::EVERY_ITEMS_MAX]);
});
