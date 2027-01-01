<?php

declare(strict_types=1);

use KraftySprouts\AdPlacr\Admin\Spaces;
use Teme\Contracts\Admin\Part;
use Teme\Contracts\Cards\CardRegion;
use Teme\Contracts\Cards\ThemeRegion;
use Teme\Contracts\Cards\ThemeRegions;

/** @return list<Part> */
function spaceParts(array $regions, array $placed = []): array
{
    return (new Spaces(new class($regions) implements ThemeRegions
    {
        public function __construct(private array $regions) {}

        public function all(): array
        {
            return $this->regions;
        }

        public function screen(): string
        {
            return '/admin/regions';
        }
    }))->parts($placed);
}

function space(string $slug, string $label, ?string $size = null, array $cards = ['ad'], ?string $group = null, ?int $minWidth = null): ThemeRegion
{
    return new ThemeRegion(new CardRegion($slug, 'wide', $size), $label, $group, $minWidth, $cards);
}

it('shows spaces made for ads and filled ones, and folds the rest away', function (): void {
    $parts = spaceParts([
        space('top', 'Header', '728x90', group: 'Ads', minWidth: 768),
        space('side', 'Sidebar', '300x250'),
        space('foot', 'Footer'),
        space('end', 'After the article'),
        space('news', 'Newsletter', cards: []),
    ], ['wide' => ['side' => ['One', 'Two'], 'end' => ['Three']], 'older' => ['strip' => ['Four']]]);

    expect($parts[0]->data['values'])->toBe(['Ads: Header, 728x90' => 'Empty · on screens from 768 pixels wide', 'Sidebar, 300x250' => 'One, Two', 'After the article' => 'Three'])
        ->and($parts[2]->kind)->toBe('fold')
        ->and($parts[2]->inside[0]['title'])->toContain('(1)')
        ->and($parts[2]->inside[0]['parts'][0]->data['values'])->toBe(['Footer' => 'Empty'])
        ->and($parts[3]->data['values'])->toBe(['strip (older)' => 'Four']);
});

it('tells two spaces with one name apart, and splits a long list', function (): void {
    $parts = spaceParts([space('a', 'Ad', '300x250'), space('b', 'Ad', '300x250'), ...array_map(fn (int $n): ThemeRegion => space("s{$n}", "Space {$n}", '300x250'), range(1, 40))]);

    expect(array_slice(array_keys($parts[0]->data['values']), 0, 2))->toBe(['Ad, 300x250', 'Ad, 300x250 (b)'])
        ->and($parts[0]->data['values'])->toHaveCount(30)->and($parts[1]->data['values'])->toHaveCount(12);
});

it('says when the theme has no space for ads', function (): void {
    expect(spaceParts([space('news', 'Newsletter', cards: [])]))->toHaveCount(1)->{0}->kind->toBe('nothing-yet');
});
