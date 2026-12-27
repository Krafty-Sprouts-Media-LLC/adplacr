<?php

declare(strict_types=1);

use KraftySprouts\AdPlacr\Ads\Ad;
use KraftySprouts\AdPlacr\Store\AdData;

it('is no ad without code, or with a place it doesn\'t know', function (): void {
    expect(Ad::from(1, 'x', adData(['code' => ''])))->toBeNull()
        ->and(Ad::from(1, 'x', adData(['code' => '  '])))->toBeNull()
        ->and(Ad::from(1, 'x', adData(['area' => 'moon'])))->toBeNull()
        ->and(Ad::from(1, 'x', adData(['spot_article' => 'sideways'])))->toBeNull();
});

it('names versions by letter, and one keeps its letter when the one before has no code', function (): void {
    $ad = ad(['code' => 'A', 'try_versions' => true, 'others' => [['code' => ''], ['code' => 'C', 'weight' => 9]]]);

    expect(array_map(fn ($v) => $v->id, $ad->versions))->toBe(['a', 'c'])->and($ad->versions[1]->weight)->toBe(9);
});

it('uses code for phones only when the box for it is ticked', function (): void {
    expect(ad(['code' => 'A', 'own_mobile' => false, 'mobile_code' => 'M'])->versions[0]->mobileCode)->toBe('')
        ->and(ad(['code' => 'A', 'own_mobile' => true, 'mobile_code' => 'M'])->versions[0]->mobileCode)->toBe('M');
});

it('counts each kind of spot by its own number, held inside its limits', function (): void {
    $all = ['paragraph' => 7, 'paragraph_step' => 3, 'heading_nth' => 2, 'block_nth' => 5, 'item' => 6, 'item_step' => 4];

    expect(ad($all)->number)->toBe(7)
        ->and(ad($all + ['x' => 1])->number)->toBe(7)
        ->and(ad(['spot_article' => 'every_p'] + $all)->number)->toBe(3)
        ->and(ad(['spot_article' => 'after_h'] + $all)->number)->toBe(2)
        ->and(ad(['spot_article' => 'before_b'] + $all)->number)->toBe(5)
        ->and(ad(['area' => 'lists', 'spot_lists' => 'after_i'] + $all)->number)->toBe(6)
        ->and(ad(['area' => 'lists', 'spot_lists' => 'every_i'] + $all)->number)->toBe(4)
        ->and(ad(['paragraph' => 136])->number)->toBe(136)
        ->and(ad(['paragraph' => 1_000_000])->number)->toBe(Ad::FURTHEST);
});

it('shows on every device when none it knows is chosen', function (): void {
    expect(ad(['devices' => []])->devices)->toBe(Ad::DEVICES)
        ->and(ad(['devices' => ['tv']])->devices)->toBe(Ad::DEVICES)
        ->and(ad(['devices' => ['mobile', 'tv']])->devices)->toBe(['mobile']);
});

it('draws only the main code while other versions are not being tried', function (): void {
    $data = ['code' => 'A', 'others' => [['code' => 'B']]];

    expect(ad($data)->versions)->toHaveCount(1)->and(ad($data + ['try_versions' => true])->versions)->toHaveCount(2);
});

it('reads an ad saved by 0.3.0, whose versions were one list', function (): void {
    $one = AdData::current(['area' => 'fixed', 'versions' => [['code' => 'A', 'own_mobile' => true, 'mobile_code' => 'M', 'weight' => 60]]]);
    $two = AdData::current(['versions' => [['code' => 'A', 'weight' => 60], ['code' => 'B', 'weight' => 40]]]);

    expect($one)->toBe(['area' => 'fixed', 'code' => 'A', 'own_mobile' => true, 'mobile_code' => 'M', 'weight' => 60, 'try_versions' => false, 'others' => []])
        ->and($two)->toMatchArray(['code' => 'A', 'weight' => 60, 'try_versions' => true, 'others' => [['code' => 'B', 'weight' => 40]]])
        ->and(AdData::current($two))->toBe($two);
});
