<?php

declare(strict_types=1);

use KraftySprouts\AdPlacr\Stats\Beacon;

it('reads a view or a click for an ad and version', function (): void {
    expect(Beacon::parse('{"event":"impression","ad":12,"version":"a"}'))->toBe(['event' => 'impression', 'ad' => 12, 'version' => 'a'])
        ->and(Beacon::parse('{"event":"click","ad":5,"version":"h"}'))->toBe(['event' => 'click', 'ad' => 5, 'version' => 'h']);
});

it('refuses anything that is not exactly that', function (string $body): void {
    expect(Beacon::parse($body))->toBeNull();
})->with([
    'not json' => ['hello'], 'a list' => ['[1,2]'], 'empty' => [''],
    'unknown event' => ['{"event":"view","ad":1,"version":"a"}'],
    'ad zero' => ['{"event":"click","ad":0,"version":"a"}'],
    'ad as text' => ['{"event":"click","ad":"1","version":"a"}'],
    'version past the last' => ['{"event":"click","ad":1,"version":"i"}'],
    'version with a line end' => ['{"event":"click","ad":1,"version":"a\n"}'],
    'missing version' => ['{"event":"click","ad":1}'],
]);
