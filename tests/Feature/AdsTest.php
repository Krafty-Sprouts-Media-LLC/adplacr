<?php

declare(strict_types=1);

use App\Domain\Plugins\LoadedPlugins;
use App\Domain\Plugins\Operations\Input\PluginToolInput;
use App\Domain\Plugins\Operations\PreviewPluginTool;
use App\Domain\Plugins\Operations\RunPluginTool;
use App\Domain\Plugins\Tools\PreviewedTool;
use App\Domain\Plugins\Tools\ToolRefusal;
use App\Domain\Site\Insertions\Operations\AllowPluginWebsite;
use App\Domain\Site\Insertions\Operations\Input\AllowPluginWebsiteInput;
use App\Domain\Site\Insertions\Operations\Input\RefusePluginWebsiteInput;
use App\Domain\Site\Insertions\Operations\RefusePluginWebsite;
use App\Domain\Support\Security\Elevation;
use App\Domain\Support\Security\OperatorElevation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use KraftySprouts\AdPlacr\Admin\AdsArea;
use Teme\Contracts\Admin\AreaContext;
use Teme\Contracts\Admin\Part;
use Teme\Contracts\Admin\Row;
use Teme\Contracts\Admin\TableQuery;
use Teme\Contracts\Lists\Cell;
use Teme\Testing\PluginUnderTest;
use Teme\Testing\TemeTestCase;

uses(TemeTestCase::class);

const FOLDER = __DIR__.'/../..';

beforeEach(function (): void {
    $this->ads = $this->plugin(FOLDER);
});

/**
 * Saves an ad through the form, as the admin does, and answers its id.
 *
 * @param  array<string, mixed>  $over
 */
function saveAd(PluginUnderTest $plugin, string $name, array $over = [], ?string $id = null): string
{
    return $plugin->area()->save('ad', $id, adData($over) + ['name' => $name, 'live' => true, 'size' => 'any'])['id'];
}

/** The area as the running plugin hands it to Teme, with the services Teme gave it. */
function runningArea(): AdsArea
{
    return app(LoadedPlugins::class)->running()['krafty-sprouts/adplacr']->pluginArea();
}

/** @return array<string, string> the names and values of the Places page, whatever part holds them */
function placesPage(): array
{
    $values = function (array $parts) use (&$values): array {
        return array_merge(...array_map(fn (Part $part): array => [...($part->data['values'] ?? []), ...$values(array_merge(...array_column($part->inside, 'parts')))], $parts), ...[[]]);
    };

    return $values(runningArea()->parts('places', new AreaContext('1', 'en', 'UTC')));
}

/** What the page at this address holds. */
function html(object $test, string $path): string
{
    return (string) $test->fetch($path)->assertOk()->getContent();
}

/** @return list<string> six paragraphs */
function story(): array
{
    return array_map(fn (int $n): string => "Paragraph number {$n}.", range(1, 6));
}

it('passes Teme\'s own check', function (): void {
    expect($this->ads->check())->toBe([]);
});

it('draws an ad after its paragraph, and stops when it is turned off', function (): void {
    $this->ads->enable();
    $id = saveAd($this->ads, 'After two', ['code' => '<ins>AD-ONE</ins>']);
    $this->publish('A story', options: ['body' => story()]);

    expect(html($this, '/a-story/'))->toMatch('#Paragraph number 2\.</p>\s*(<style>.*?</style>)?<div class="adplacr adplacr-ad-'.$id.'#s')->toContain('AD-ONE')->toContain('Advertisement');

    $this->ads->area()->act('ad', 'disable', [$id]);

    expect(html($this, '/a-story/'))->not->toContain('AD-ONE');
});

it('reaches a paragraph far down a long article, from either end', function (): void {
    $this->ads->enable();
    saveAd($this->ads, 'Far down', ['paragraph' => 136, 'code' => 'FAR-DOWN']);
    saveAd($this->ads, 'Third from last', ['paragraph' => 3, 'count_from' => 'end', 'code' => 'NEAR-LAST']);
    $this->publish('Long', options: ['body' => array_map(fn (int $n): string => "Paragraph number {$n}.", range(1, 140))]);
    $page = html($this, '/long/');
    $at = fn (string $words): int => (int) strpos($page, $words);

    expect($at('FAR-DOWN'))->toBeGreaterThan($at('Paragraph number 136.'))->toBeLessThan($at('Paragraph number 137.'))
        ->and($at('NEAR-LAST'))->toBeGreaterThan($at('Paragraph number 138.'))->toBeLessThan($at('Paragraph number 139.'));
});

it('draws nothing before an ad\'s start or after its end', function (): void {
    $this->ads->enable();
    saveAd($this->ads, 'Later', ['start' => now()->addDay()->format('Y-m-d\TH:i'), 'code' => 'LATER']);
    saveAd($this->ads, 'Over', ['end' => now()->subDay()->format('Y-m-d\TH:i'), 'code' => 'OVER']);
    saveAd($this->ads, 'Now', ['start' => now()->subDay()->format('Y-m-d\TH:i'), 'end' => now()->addDay()->format('Y-m-d\TH:i'), 'code' => 'RIGHT-NOW']);
    $this->publish('A story', options: ['body' => story()]);

    expect(html($this, '/a-story/'))->toContain('RIGHT-NOW')->not->toContain('LATER')->not->toContain('OVER');
});

it('draws on the whole site, stuck to the screen and between articles in a list', function (): void {
    $this->ads->enable();
    saveAd($this->ads, 'Top', ['area' => 'page', 'spot_page' => 'top', 'code' => 'TOP-AD']);
    saveAd($this->ads, 'Bar', ['area' => 'fixed', 'spot_fixed' => 'bar_bottom', 'code' => 'BAR-AD']);
    saveAd($this->ads, 'List', ['area' => 'lists', 'spot_lists' => 'after_i', 'item' => 1, 'lists' => ['latest'], 'code' => 'LIST-AD']);
    $this->publish('One');
    $this->publish('Two');
    $this->publish('Three');

    expect(html($this, '/'))->toContain('TOP-AD')->toContain('BAR-AD')->toContain('LIST-AD')
        ->and(html($this, '/one/'))->toContain('TOP-AD')->toContain('BAR-AD')->not->toContain('LIST-AD')
        // Teme cleans every ad's markup, and leaves the style that keeps a wide one inside its place.
        ->and(html($this, '/one/'))->toContain('min-width:0;overflow-x:clip');
});

it('draws the ad its card names, in a theme\'s region and in one article, and remembers where', function (): void {
    $this->ads->enable();
    $id = saveAd($this->ads, 'By hand', ['area' => 'hand', 'code' => 'HAND-AD']);
    $card = ['card' => 'adplacr:ad', 'values' => ['ad' => $id]];
    $this->publish('Carded', options: ['cards' => [$card]]);
    $this->publish('Plain');

    expect(html($this, '/carded/'))->toContain('HAND-AD')
        ->and(html($this, '/plain/'))->not->toContain('HAND-AD')
        ->and(DB::table('adplacr_cards')->whereNull('region')->pluck('ad_id')->all())->toBe([(int) $id]);

    $this->theme('default')->fillRegion('after-content', [['type' => 'plugin-card', 'attrs' => $card]]);

    expect(html($this, '/plain/'))->toContain('HAND-AD')
        ->and(DB::table('adplacr_cards')->whereNotNull('region')->value('region'))->toBe('after-content')
        ->and($this->ads->area()->rows('ad')['rows'][0]['cells']['place']['value'])->toContain('after-content');

    $this->ads->area()->act('ad', 'delete', [$id]);

    expect(html($this, '/plain/'))->not->toContain('HAND-AD')->and(DB::table('adplacr_cards')->count())->toBe(0);
});

it('keeps what a hidden box held when the place changes and changes back', function (): void {
    $this->ads->enable();
    $id = saveAd($this->ads, 'Moves', ['paragraph' => 5]);
    saveAd($this->ads, 'Moves', ['area' => 'fixed', 'spot_fixed' => 'bar_top'], $id);

    expect($this->ads->area()->values('ad', $id))->toMatchArray(['area' => 'fixed', 'spot_fixed' => 'bar_top', 'paragraph' => 5, 'live' => true]);
});

it('still draws an ad saved by 0.3.0, and shows it in the new boxes', function (): void {
    $this->ads->enable();
    $id = saveAd($this->ads, 'Older');
    DB::table('adplacr_ads')->where('id', $id)->update(['data' => json_encode(['area' => 'article', 'spot_article' => 'after_p', 'paragraph' => 1, 'versions' => [['code' => 'OLD-SHAPE', 'own_mobile' => false, 'weight' => 50]]])]);
    $this->publish('A story', options: ['body' => story()]);

    expect(html($this, '/a-story/'))->toContain('OLD-SHAPE')
        ->and($this->ads->area()->values('ad', $id))->toMatchArray(['code' => 'OLD-SHAPE', 'try_versions' => false])->not->toHaveKey('versions');
});

it('refuses what can\'t work, in words', function (array $values, string $words): void {
    $this->ads->enable();
    saveAd($this->ads, 'Taken');

    expect(fn () => $this->ads->area()->save('ad', null, $values + ['name' => 'New', 'live' => true] + adData()))->toThrow($words);
})->with([
    'a name in use' => [['name' => 'taken'], 'Another ad is called'],
    'on without code' => [['code' => ''], 'Paste the ad code before'],
    'an end before the start' => [['start' => '2027-02-01T10:00', 'end' => '2027-01-01T10:00'], 'ends before it starts'],
]);

it('writes nothing for someone who may not manage ads', function (): void {
    $this->ads->enable();
    $editor = $this->person('editor');

    expect(fn () => $this->ads->area()->save('ad', null, ['name' => 'Sneaky', 'live' => true] + adData(), $editor))->toThrow('Not permitted')
        ->and(DB::table('adplacr_ads')->count())->toBe(0);
});

it('lists ads with their place and state, finds them by name, and copies one that starts off', function (): void {
    $this->ads->enable();
    $id = saveAd($this->ads, 'Mid-article', ['spot_article' => 'every_p', 'paragraph_step' => 4]);
    saveAd($this->ads, 'Off one', ['live' => false]);
    saveAd($this->ads, 'Ended one', ['end' => now()->subDay()->format('Y-m-d\TH:i')]);
    [$on, $off] = [Cell::onOff(true)->value, Cell::onOff(false)->value];
    $this->ads->area()->act('ad', 'duplicate', [$id]);
    // The kit reads the overview's table, which has no state; the Ads page's rows come from the same method.
    $area = runningArea();
    $rows = fn (array $filters = [], ?string $sort = null) => $area->rows('ad', new TableQuery(1, 25, '', $filters, $sort, 'desc'), new AreaContext('1', 'en', 'UTC'))->rows;
    $cells = array_map(fn (Row $row): array => [$row->cells['name']->value, $row->cells['place']->value, $row->cells['live']->value], $rows());

    expect($cells)->toBe([['Ended one', 'After paragraph 2 · Ended', $on], ['Mid-article', 'Every 4 paragraphs', $on], ['Mid-article (copy)', 'Every 4 paragraphs', $off], ['Off one', 'After paragraph 2', $off]])
        ->and($rows(['status' => 'off']))->toHaveCount(2)
        ->and($rows(['area' => 'fixed']))->toBe([])
        ->and($rows(sort: 'name')[0]->cells['name']->value)->toBe('Off one')
        ->and($this->ads->area()->rows('ad', 'off')['total'])->toBe(1);
});

it('asks for an ad\'s inline script and website to be approved, as the form shows', function (): void {
    $this->ads->enable();
    saveAd($this->ads, 'Network', ['code' => '<script async src="https://ads.example.net/a.js"></script><script>window.adUnit=1</script><ins>K</ins>']);
    $this->publish('A story', options: ['body' => story()]);

    expect(html($this, '/a-story/'))->toContain('<ins>K</ins>')->not->toContain('window.adUnit=1')
        ->and(DB::table('plugin_scripts')->where('plugin_code', 'adplacr')->pluck('script')->all())->toBe(['window.adUnit=1'])
        ->and(DB::table('plugin_websites')->where('plugin_code', 'adplacr')->pluck('host')->all())->toBe(['ads.example.net']);

    // Teme 5 leaves the website's script out of the page until a person allows it.
    app()->instance(Elevation::class, new OperatorElevation);
    app(AllowPluginWebsite::class)->execute(new AllowPluginWebsiteInput('adplacr', 'script', 'ads.example.net', (string) $this->person('administrator')->id));

    expect(html($this, '/a-story/'))->toContain('https://ads.example.net/a.js');
});

it('says an ad that is on needs approval until its website and script are allowed, and when one is refused', function (): void {
    $this->ads->enable();
    $code = '<script async src="https://ads.example.net/a.js"></script><script>window.adUnit=2</script>';
    $id = saveAd($this->ads, 'Network', ['code' => $code]);
    saveAd($this->ads, 'Off', ['code' => $code, 'live' => false]);
    saveAd($this->ads, 'Plain');
    $context = new AreaContext('1', 'en', 'UTC');
    $place = fn (): string => runningArea()->row('ad', $id, $context)->cells['place']->value;
    $names = fn (): array => array_map(fn (Row $row): string => $row->cells['name']->value, runningArea()->rows('ad', new TableQuery(1, 25, '', ['status' => 'blocked'], null, 'asc'), $context)->rows);

    expect($place())->toBe('After paragraph 2 · Needs approval')
        ->and($names())->toBe(['Network'])
        ->and(runningArea()->header('ad', $id, $context)->status)->toBe('Needs approval')
        ->and(runningArea()->header('ad', $id, $context)->meta[0])->toBe('To allow: ads.example.net, a script')
        ->and(placesPage()['Network'])->toBe('To allow: ads.example.net, a script');

    app()->instance(Elevation::class, new OperatorElevation);
    $person = (string) $this->person('administrator')->id;
    app(AllowPluginWebsite::class)->execute(new AllowPluginWebsiteInput('adplacr', 'script', 'ads.example.net', $person));

    expect(runningArea()->header('ad', $id, $context)->meta[0])->toBe('To allow: a script');

    DB::table('plugin_scripts')->where('plugin_code', 'adplacr')->update(['state' => 'approved']);

    expect($place())->toBe('After paragraph 2')->and($names())->toBe([])->and(placesPage())->not->toHaveKey('Network')
        ->and(runningArea()->header('ad', $id, $context)->status)->toBe('On');

    $other = saveAd($this->ads, 'Refused', ['code' => '<iframe src="https://frames.example.org/x"></iframe>']);
    app(RefusePluginWebsite::class)->execute(new RefusePluginWebsiteInput((string) DB::table('plugin_websites')->where('host', 'frames.example.org')->value('id'), $person));

    expect(runningArea()->header('ad', $other, $context))->status->toBe('Not allowed to load')->meta->toContain('Refused: frames.example.org');
});

it('lists the theme\'s spaces that take an ad, empty ones too, and the ads in them', function (): void {
    $this->ads->enable();
    $id = saveAd($this->ads, 'By hand', ['area' => 'hand', 'code' => 'HAND-AD']);
    $before = placesPage();
    $this->theme('default')->fillRegion('after-content', [['type' => 'plugin-card', 'attrs' => ['card' => 'adplacr:ad', 'values' => ['ad' => $id]]]]);
    $after = array_diff_assoc(placesPage(), $before);

    expect($before)->toContain('Empty')->and(array_values($after))->toBe(['By hand']);
});

it('has Teme link the counting script on a page with an ad, placed or as a card, and nowhere else', function (): void {
    $this->ads->enable();
    $script = '#<script type="module" defer src="[^"]*/adplacr/resources/tracking\.js\?v=#';
    $this->publish('No ad', options: ['body' => story()]);

    expect(html($this, '/no-ad/'))->not->toContain('tracking.js');

    $id = saveAd($this->ads, 'By hand', ['area' => 'hand', 'code' => 'HAND-AD']);
    $this->publish('Carded', options: ['cards' => [['card' => 'adplacr:ad', 'values' => ['ad' => $id]]]]);

    expect(html($this, '/carded/'))->toMatch($script)->not->toContain('data-adplacr-count')
        ->and(html($this, '/no-ad/'))->not->toContain('tracking.js');

    $this->ads->changeSettings(['analytics_enabled' => true]);
    saveAd($this->ads, 'Placed');

    expect(html($this, '/no-ad/'))->toMatch($script)->toContain('data-adplacr-count="1"');
});

it('counts views and clicks only while counting is on, for an ad and version that show', function (): void {
    $this->ads->enable();
    $id = (int) saveAd($this->ads, 'Counted');
    $send = fn (string $event, int $ad, string $version = 'a', array $headers = ['X-Adplacr' => '1']) => $this->fetch('/adplacr/track', 'POST', $headers + ['Content-Type' => 'application/json'], json_encode(['event' => $event, 'ad' => $ad, 'version' => $version]));

    $send('impression', $id)->assertNoContent();
    expect(DB::table('adplacr_counts')->count())->toBe(0);

    $this->ads->changeSettings(['analytics_enabled' => true]);
    $send('impression', $id)->assertNoContent();
    $send('impression', $id)->assertNoContent();
    $send('click', $id)->assertNoContent();
    $send('click', $id, 'b')->assertNoContent();
    $send('click', $id + 99)->assertNoContent();
    $send('click', $id, 'a', [])->assertStatus(401);
    $send('view', $id)->assertStatus(400);

    expect((array) DB::table('adplacr_counts')->sole(['ad_id', 'version', 'views', 'clicks']))->toBe(['ad_id' => $id, 'version' => 'a', 'views' => 2, 'clicks' => 1])
        ->and($this->ads->area()->figures('overview', 'totals')['views']['value'])->toBe(2)
        ->and($this->ads->area()->figures('overview', 'totals')['rate']['value'])->toBe(0.5)
        ->and($this->ads->area()->rows('ad')['rows'][0]['cells']['views']['value'])->toBe(2);
});

it('says nothing was counted instead of showing zeros', function (): void {
    $this->ads->enable();
    saveAd($this->ads, 'Quiet');

    expect($this->ads->area()->figures('overview', 'totals')['views']['value'] ?? null)->toBeNull()
        ->and($this->ads->area()->figures('overview', 'now')['on']['value'])->toBe(1);
});

it('removes counts older than the time they are kept', function (): void {
    $this->ads->enable();
    $this->ads->changeSettings(['analytics_enabled' => true, 'retention_days' => '30']);
    DB::table('adplacr_counts')->insert([
        ['ad_id' => 1, 'version' => 'a', 'day' => gmdate('Y-m-d', time() - 31 * 86400), 'views' => 9, 'clicks' => 0],
        ['ad_id' => 1, 'version' => 'a', 'day' => gmdate('Y-m-d', time() - 29 * 86400), 'views' => 7, 'clicks' => 0],
    ]);

    expect($this->ads->runJob('prune')->state)->toBe('finished')->and(DB::table('adplacr_counts')->pluck('views')->all())->toBe([7]);
});

it('brings the ads of 0.2.0 over once, with their counts, and leaves them alone after that', function (): void {
    $this->ads->enable();
    DB::table('settings')->updateOrInsert(['group_key' => 'plugin.adplacr'], ['overrides' => json_encode(['ad1_name' => 'Old one', 'ad1_status' => 'active', 'ad1_position' => 'after_content', 'ad1_code' => 'OLD-AD', 'ad2_code' => 'SECOND']), 'version' => 1, 'updated_at' => now()]);
    Cache::flush();
    DB::table('adplacr_daily')->insert(['day' => gmdate('Y-m-d'), 'slot' => 1, 'version' => '1a', 'impressions' => 40, 'clicks' => 2]);
    saveAd($this->ads, 'Old one', ['live' => false]);

    expect($this->ads->runJob('move-old-ads')->message)->toContain('Brought 2 ads')
        ->and(DB::table('adplacr_ads')->orderBy('id')->pluck('live', 'name')->all())->toBe(['Old one' => false, 'Old one (2)' => true, 'Ad 2' => false])
        ->and((int) DB::table('adplacr_counts')->sum('views'))->toBe(40);

    $this->publish('A story', options: ['body' => story()]);
    expect(html($this, '/a-story/'))->toContain('OLD-AD')->not->toContain('SECOND');

    $this->ads->area()->act('ad', 'delete', [(string) DB::table('adplacr_ads')->where('name', 'Ad 2')->value('id')]);
    expect($this->ads->runJob('move-old-ads')->message)->toContain('No ads from an older version')->and(DB::table('adplacr_ads')->count())->toBe(2);
});

it('has pages drawn again when an ad ends', function (): void {
    $this->ads->enable();
    $id = saveAd($this->ads, 'Ending');
    expect($this->ads->runJob('dates')->message)->toContain('No ad started or ended');

    DB::table('adplacr_ads')->where('id', $id)->update(['ends_at' => now()->subMinutes(5)]);
    expect($this->ads->runJob('dates')->message)->toContain('drawn again');
});

it('leaves nothing behind for the next request', function (): void {
    $this->ads->enable();
    saveAd($this->ads, 'Everywhere', ['area' => 'page', 'spot_page' => 'top']);
    saveAd($this->ads, 'Inside');
    $this->publish('A story', options: ['body' => story()]);

    $this->assertWorkerSafe(['/', '/a-story/'], 40);
});

it('lists the ads for a connected app, with where they are and whether each is on, and never their code', function (): void {
    $this->ads->enable();
    $one = saveAd($this->ads, 'After two', ['code' => '<ins>SECRET-CODE</ins>']);
    $two = saveAd($this->ads, 'Sidebar', ['area' => 'hand', 'live' => false]);
    $ran = $this->ads->tool('list-ads');

    expect($ran->refused)->toBeNull()
        ->and($ran->output)->toBe(['ids' => [(int) $one, (int) $two], 'names' => ['After two', 'Sidebar'], 'places' => ['After paragraph 2', 'Not placed yet'], 'on' => [true, false], 'total' => 2])
        ->and(json_encode($ran))->not->toContain('SECRET-CODE')
        ->and($this->ads->tool('list-ads', ['search' => 'side'])->output['names'])->toBe(['Sidebar'])
        ->and($this->ads->tool('list-ads', ['page' => 2])->output)->toMatchArray(['ids' => [], 'total' => 2]);
});

it('switches an ad for a connected app after saying what it would change, and redraws the pages', function (): void {
    $this->ads->enable();
    $id = (int) saveAd($this->ads, 'After two', ['code' => 'AD-ONE']);
    $card = (int) saveAd($this->ads, 'By hand', ['area' => 'hand', 'code' => 'HAND-AD']);
    $this->publish('A story', options: ['body' => story(), 'cards' => [['card' => 'adplacr:ad', 'values' => ['ad' => (string) $card]]]]);

    expect(html($this, '/a-story/'))->toContain('AD-ONE')->toContain('HAND-AD');

    $off = $this->ads->tool('switch-ad', ['id' => $id, 'on' => false]);
    $this->ads->tool('switch-ad', ['id' => $card, 'on' => false]);

    expect($off->changes)->toHaveCount(1)
        ->and($off->changes[0]->what)->toBe('Turn the ad “After two” off')
        ->and($off->output)->toBe(['id' => $id, 'on' => false, 'changed' => true])
        ->and(html($this, '/a-story/'))->not->toContain('AD-ONE')->not->toContain('HAND-AD');

    $again = $this->ads->tool('switch-ad', ['id' => $id, 'on' => false]);

    expect($again->changes)->toBe([])->and($again->output['changed'])->toBeFalse()
        ->and($this->ads->tool('switch-ad', ['id' => $id, 'on' => true])->summary)->toBe('“After two” is now on.')
        ->and(html($this, '/a-story/'))->toContain('AD-ONE');
});

it('changes nothing when the app only previews, or runs without a preview', function (): void {
    $this->ads->enable();
    $id = (int) saveAd($this->ads, 'After two');
    $call = new PluginToolInput('adplacr', 'switch-ad', ['id' => $id, 'on' => false], null, 'test-key', 'Test', true, (string) $this->person('administrator')->id, null);
    $live = fn (): bool => (bool) DB::table('adplacr_ads')->where('id', $id)->value('live');

    expect(app(PreviewPluginTool::class)->execute($call))->toBeInstanceOf(PreviewedTool::class)->and($live())->toBeTrue();

    try {
        $ran = app(RunPluginTool::class)->execute($call);
    } catch (ToolRefusal $refusal) {
        $ran = $refusal;
    }

    expect($ran)->toBeInstanceOf(ToolRefusal::class)->and($live())->toBeTrue();
});

it('refuses a connected app an ad with no code, one that is gone, and a person who may not manage ads', function (): void {
    $this->ads->enable();
    $empty = (int) saveAd($this->ads, 'Empty', ['code' => '', 'live' => false]);
    $id = (int) saveAd($this->ads, 'After two');
    $editor = $this->person('editor');

    expect($this->ads->tool('switch-ad', ['id' => $empty, 'on' => true])->summary)->toContain('has no ad code yet')
        ->and($this->ads->tool('switch-ad', ['id' => 999, 'on' => true])->summary)->toContain('No ad has that id')
        ->and($this->ads->tool('list-ads', [], $editor)->refused)->not->toBeNull()
        ->and($this->ads->tool('switch-ad', ['id' => $id, 'on' => false], $editor)->refused)->not->toBeNull()
        ->and(DB::table('adplacr_ads')->pluck('live', 'id')->all())->toBe([$empty => false, $id => true]);
});
