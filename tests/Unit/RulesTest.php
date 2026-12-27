<?php

declare(strict_types=1);

use KraftySprouts\AdPlacr\Ads\PageBeingDrawn;

it('limits nothing while the switch is off, whatever the boxes hold', function (): void {
    $ad = ad(['limit' => false, 'types' => ['page'], 'never_paths' => '/']);

    expect($ad->rules->allow(PageBeingDrawn::article(article())))->toBeTrue();
});

it('shows only in the content types chosen', function (): void {
    expect(allowed(['types' => ['page']]))->toBeFalse()->and(allowed(['types' => ['post', 'page']]))->toBeTrue();
});

it('counts a regional variant as its language', function (): void {
    expect(allowed(['languages' => ['en']], article(language: 'en-GB')))->toBeTrue()
        ->and(allowed(['languages' => ['fr']], article(language: 'en')))->toBeFalse();
});

it('needs a match in every taxonomy that has an "only"', function (): void {
    $rules = ['only_categories' => ['a', 'b'], 'only_tags' => ['t']];

    expect(allowed($rules, article(terms: ['category' => ['b'], 'tag' => ['t']])))->toBeTrue()
        ->and(allowed($rules, article(terms: ['category' => ['b']])))->toBeFalse()
        ->and(allowed($rules))->toBeFalse();
});

it('stays away for any one "never", even where an "only" fits', function (): void {
    $rules = ['only_categories' => ['a'], 'never_tags' => ['sponsored']];

    expect(allowed($rules, article(terms: ['category' => ['a'], 'tag' => ['sponsored']])))->toBeFalse()
        ->and(allowed($rules, article(terms: ['category' => ['a'], 'tag' => ['x']])))->toBeTrue();
});

it('reads addresses one on each line, in any letter case', function (): void {
    expect(allowed(['only_paths' => "/reviews/\n\n /Guides/ "], article(path: '/guides/boots/')))->toBeTrue()
        ->and(allowed(['only_paths' => '/reviews/'], article(path: '/news/')))->toBeFalse()
        ->and(allowed(['never_paths' => '/news/'], article(path: '/news/today/')))->toBeFalse();
});
