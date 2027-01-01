<?php

declare(strict_types=1);

use KraftySprouts\AdPlacr\Ads\Approvals;
use Teme\Contracts\Insertions\ApprovalStates;

/** @param  array<string, string>  $states  by "kind host", or the script's text */
function missing(array $data, array $states = []): array
{
    return (new Approvals(new class($states) implements ApprovalStates
    {
        public function __construct(private array $states) {}

        public function website(string $kind, string $host): ?string
        {
            return $this->states["{$kind} {$host}"] ?? null;
        }

        public function script(string $script): ?string
        {
            return $this->states[$script] ?? null;
        }
    }))->missing(adData($data));
}

it('reads the websites and scripts an ad\'s code names, and leaves out what is allowed', function (): void {
    $code = '<script src="//A.example.com/x.js"></script><iframe src="https://b.example.com/"></iframe><img src="https://c.example.com/p.gif"><script>go()</script>';

    expect(missing(['code' => $code], ['script a.example.com' => 'allowed', 'frame b.example.com' => 'refused', 'img c.example.com' => 'waiting']))
        ->toBe(['waiting' => ['c.example.com', 'a script'], 'refused' => ['b.example.com']])
        ->and(missing(['code' => $code], ['script a.example.com' => 'allowed', 'frame b.example.com' => 'allowed', 'img c.example.com' => 'allowed', 'go()' => 'allowed']))->toBe(['waiting' => [], 'refused' => []]);
});

it('looks at the code for phones and other versions, and only while they are used', function (): void {
    $more = ['mobile_code' => '<img src="https://m.example.com/1">', 'others' => [['code' => '<img src="https://v.example.com/1">', 'weight' => 50]]];

    expect(missing($more + ['own_mobile' => true, 'try_versions' => true])['waiting'])->toBe(['m.example.com', 'v.example.com'])
        ->and(missing($more)['waiting'])->toBe([]);
});

it('skips what nobody could allow or Teme never asks about', function (): void {
    expect(missing(['code' => '<img src="http://a.example.com/1"><img src="https://b.example.com:8443/1"><img src="/local.png"><script type="application/json">{"a":1}</script><script> </script>'])['waiting'])->toBe([]);
});
