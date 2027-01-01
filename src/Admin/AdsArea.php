<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Admin;

use DateTimeImmutable;
use DateTimeZone;
use KraftySprouts\AdPlacr\Ads\Ad;
use KraftySprouts\AdPlacr\Ads\Approvals;
use KraftySprouts\AdPlacr\Ads\Placement;
use KraftySprouts\AdPlacr\Stats\Counter;
use KraftySprouts\AdPlacr\Store\AdStore;
use Teme\Contracts\Admin\AreaContext;
use Teme\Contracts\Admin\AreaPeriod;
use Teme\Contracts\Admin\Chart;
use Teme\Contracts\Admin\DrawsPageParts;
use Teme\Contracts\Admin\FieldAnswer;
use Teme\Contracts\Admin\FieldChoice;
use Teme\Contracts\Admin\Figure;
use Teme\Contracts\Admin\HasAreaCounts;
use Teme\Contracts\Admin\HasAreaEarliest;
use Teme\Contracts\Admin\HasRecordHeader;
use Teme\Contracts\Admin\HasRecordStatistics;
use Teme\Contracts\Admin\HasRowById;
use Teme\Contracts\Admin\OffersFieldChoices;
use Teme\Contracts\Admin\Part;
use Teme\Contracts\Admin\PartButton;
use Teme\Contracts\Admin\PartLink;
use Teme\Contracts\Admin\PluginArea;
use Teme\Contracts\Admin\RecordHeader;
use Teme\Contracts\Admin\RecordPage;
use Teme\Contracts\Admin\Row;
use Teme\Contracts\Admin\RowPage;
use Teme\Contracts\Admin\Saved;
use Teme\Contracts\Admin\TableQuery;
use Teme\Contracts\Admin\TransfersRecords;
use Teme\Contracts\Cards\CardsChanged;
use Teme\Contracts\Content\WriteRefused;
use Teme\Contracts\Lists\Cell;
use Teme\Contracts\Site\SiteInfo;

/**
 * Ad Placr's screens: the overview, the list of ads, one ad's form and statistics, and where ads are now.
 * Teme draws them; this hands it the data and stores what people save.
 */
final readonly class AdsArea implements DrawsPageParts, HasAreaCounts, HasAreaEarliest, HasRecordHeader, HasRecordStatistics, HasRowById, OffersFieldChoices, PluginArea, TransfersRecords
{
    private const array AREAS = [
        'article' => ['Inside articles', 'The best-read spots. Two or three an article is plenty.'],
        'lists' => ['Between articles in lists', 'The home page, categories, tags and search, where the theme allows it.'],
        'fixed' => ['Stuck to the screen', 'One ad for each edge of the screen.'],
        'page' => ['Whole site', 'Every page, unless you limit it.'],
    ];

    public function __construct(private SiteInfo $site, private CardsChanged $cards, private Spaces $spaces, private Approvals $approvals) {}

    public function figures(string $page, string $block, AreaContext $context): array
    {
        if ($block === 'now') {
            return ['on' => Figure::number(AdStore::countOn()), 'all' => Figure::number(AdStore::count())];
        }

        return self::totals($context->period, null);
    }

    public function chart(string $page, string $block, AreaContext $context): Chart
    {
        return self::days($context->period, null);
    }

    public function recordFigures(string $record, string $id, string $block, AreaContext $context): array
    {
        return self::totals($context->period, (int) $id);
    }

    public function recordChart(string $record, string $id, string $block, AreaContext $context): Chart
    {
        return self::days($context->period, (int) $id);
    }

    public function earliest(AreaContext $context): ?string
    {
        return Counter::firstDay();
    }

    public function counts(AreaContext $context): array
    {
        return ['ads' => AdStore::count()];
    }

    public function rows(string $record, TableQuery $query, AreaContext $context): RowPage
    {
        $counts = $query->period === null ? self::lastThirtyDays() : Counter::byAd($query->period->start, $query->period->end);
        $byHand = self::byHand();
        $ads = array_filter(AdStore::all($query->search), function (object $ad) use ($query): bool {
            $status = $query->filters['status'] ?? '';
            $fits = $status === 'blocked' ? $this->blocked($ad) !== '' : in_array($status, ['', self::status($ad)[0]], true);

            return $fits && in_array($query->filters['area'] ?? '', ['', $ad->area], true);
        });

        // The overview's table is the best ads of its period; a table with no period starts by name.
        $sort = $query->sort ?? ($query->period === null ? null : 'views');

        if ($sort === 'views' || $sort === 'clicks') {
            $ascending = $query->sort !== null && $query->direction === 'asc';
            usort($ads, static function (object $a, object $b) use ($counts, $sort, $ascending): int {
                $order = ($counts[$a->id][$sort] ?? 0) <=> ($counts[$b->id][$sort] ?? 0);

                return $ascending ? $order : -$order;
            });
        } elseif ($sort === 'name' && $query->direction === 'desc') {
            $ads = array_reverse($ads);
        }

        $shown = array_slice(array_values($ads), ($query->page - 1) * $query->perPage, $query->perPage);

        return new RowPage(array_map(fn (object $ad): Row => $this->adRow($ad, $counts, $byHand), $shown), count($ads));
    }

    public function row(string $record, string $id, AreaContext $context): ?Row
    {
        $ad = AdStore::find($id);

        return $ad === null ? null : $this->adRow($ad, self::lastThirtyDays(), self::byHand());
    }

    public function values(string $record, string $id, AreaContext $context): ?array
    {
        $ad = AdStore::find($id);

        return $ad === null ? null : ['name' => $ad->name, 'live' => $ad->live] + $ad->data;
    }

    public function save(string $record, ?string $id, array $values, AreaContext $context): Saved
    {
        $stored = $id === null ? null : AdStore::find($id);

        if ($id !== null && $stored === null) {
            throw new WriteRefused('This ad was deleted.');
        }

        // A field that is hidden isn't sent, and keeps what it held.
        $values += $stored === null ? [] : ['name' => $stored->name, 'live' => $stored->live] + $stored->data;
        $name = trim(is_string($values['name'] ?? null) ? $values['name'] : '');
        $live = ($values['live'] ?? false) === true;
        unset($values['name'], $values['live']);
        $same = AdStore::idNamed($name);
        $zone = new DateTimeZone($this->site->timeZone());
        $start = AdStore::moment($values['start'] ?? null, $zone);
        $end = AdStore::moment($values['end'] ?? null, $zone);

        if ($name === '') {
            throw new WriteRefused('Give the ad a name.');
        }

        if ($same !== null && $same !== $stored?->id) {
            throw new WriteRefused("Another ad is called “{$name}”. Give this one a name of its own.");
        }

        if ($live && ! Ad::hasCode($values)) {
            throw new WriteRefused('Paste the ad code before you turn this ad on.');
        }

        if ($start !== null && $end !== null && $end <= $start) {
            throw new WriteRefused('The ad ends before it starts. Change one of the dates.');
        }

        if (($values['area'] ?? '') === 'page' && ($values['spot_page'] ?? '') === 'region' && ($values['region'] ?? '') === '') {
            throw new WriteRefused('Choose the region the ad goes next to.');
        }

        $saved = AdStore::save($stored?->id, $name, $live, $values, $zone);
        $this->cards->notify();

        return new Saved((string) $saved);
    }

    public function act(string $record, string $action, array $ids, AreaContext $context): Saved
    {
        $ads = array_values(array_filter(array_map(AdStore::find(...), $ids)));
        $numbers = array_map(static fn (object $ad): int => $ad->id, $ads);

        if ($action === 'enable') {
            foreach ($ads as $ad) {
                if (! Ad::hasCode($ad->data)) {
                    throw new WriteRefused("“{$ad->name}” has no ad code yet. Paste it before you turn the ad on.");
                }
            }
        }

        match ($action) {
            'enable' => AdStore::turn($numbers, true),
            'disable' => AdStore::turn($numbers, false),
            'delete' => AdStore::delete($numbers),
            'duplicate' => array_walk($ads, $this->duplicate(...)),
            default => throw new WriteRefused('Ad Placr doesn’t know that action.'),
        };

        $this->cards->notify();

        return new Saved((string) ($ids[0] ?? 'none'), $ads !== []);
    }

    public function header(string $record, string $id, AreaContext $context): ?RecordHeader
    {
        $ad = AdStore::find($id);

        if ($ad === null) {
            return null;
        }

        [, $words, $tone] = self::status($ad);
        $blocked = $this->blocked($ad);

        return new RecordHeader($blocked === '' ? $words : $blocked, $blocked === '' ? $tone : 'warn', array_values(array_filter([$this->missingLine($ad), self::place($ad, self::byHand()), self::versionsLine($ad)])));
    }

    public function fieldChoices(string $form, string $field): array
    {
        return array_map(static fn (object $language): FieldChoice => new FieldChoice($language->tag, $language->name), array_slice($this->site->languages(), 0, 50));
    }

    public function exportRecords(string $record, ?string $after): RecordPage
    {
        $ads = array_values(array_filter(AdStore::all(), static fn (object $ad): bool => $after === null || $ad->id > (int) $after));
        usort($ads, static fn (object $a, object $b): int => $a->id <=> $b->id);
        $page = array_slice($ads, 0, 200);
        $items = array_map(static fn (object $ad): array => ['key' => $ad->name, 'values' => ['name' => $ad->name, 'live' => $ad->live] + $ad->data], $page);

        return new RecordPage($items, count($ads) > 200 ? (string) $page[199]->id : null);
    }

    public function recordByKey(string $record, string $key): ?string
    {
        $id = AdStore::idNamed($key);

        return $id === null ? null : (string) $id;
    }

    public function parts(string $page, AreaContext $context): array
    {
        $ads = AdStore::all();
        $rules = [];

        foreach (self::AREAS as $area => [$label, $tip]) {
            $names = array_map(static fn (object $ad): string => $ad->name, array_filter($ads, static fn (object $ad): bool => $ad->area === $area && self::status($ad)[0] === 'on'));
            $rules[$label] = $names === [] ? "None yet. {$tip}" : Words::some($names);
        }

        $placed = [];
        $articles = [];

        foreach (AdStore::placedByHand() as $card) {
            if ($card->region !== null) {
                $placed[(string) $card->theme][$card->region][] = $card->name;
            } elseif (count($articles) < 30) {
                $articles["{$card->name}, card ".(count($articles) + 1)] = PartLink::toItem('Open the article', $card->item_id);
            }
        }

        $blocked = [];

        foreach ($ads as $ad) {
            if ($this->blocked($ad) !== '' && count($blocked) < 30) {
                $blocked[$ad->name] = $this->missingLine($ad);
            }
        }

        return [
            Part::small('Where ads are on your site now. An ad that is off isn’t listed under your rules.'),
            ...($blocked === [] ? [] : [Part::values('On, but can stay blank', $blocked), Part::small('Open the ad. What it waits for is under its ad code.')]),
            Part::values('Placed by your rules', $rules),
            Part::text('Change an ad’s place', 'Open the ad, and choose under Where it appears.', PartButton::open('Go to Ads', 'ads')),
            ...$this->spaces->parts($placed),
            ...($articles === [] ? [] : [Part::values('In single articles', $articles)]),
        ];
    }

    public function pressed(string $page, string $action, string $value, AreaContext $context): FieldAnswer
    {
        return FieldAnswer::bad('Ad Placr doesn’t know that button.');
    }

    /**
     * What an ad is doing: a word to filter by, words to show and their tone.
     *
     * @return array{string, string, string}
     */
    private static function status(object $ad): array
    {
        $now = time();

        return match (true) {
            ! Ad::hasCode($ad->data) => ['off', 'No code yet', 'warn'],
            ! $ad->live => ['off', 'Off', 'neutral'],
            $ad->ends_at !== null && strtotime($ad->ends_at) <= $now => ['ended', 'Ended', 'neutral'],
            $ad->starts_at !== null && strtotime($ad->starts_at) > $now => ['waiting', 'Not started', 'info'],
            default => ['on', 'On', 'ok'],
        };
    }

    /** Why an ad that is on can stay blank, in two or three words; empty when nothing it loads is missing. */
    private function blocked(object $ad): string
    {
        if (self::status($ad)[0] !== 'on') {
            return '';
        }

        $missing = $this->approvals->missing($ad->data);

        return match (true) {
            $missing['waiting'] !== [] => 'Needs approval',
            $missing['refused'] !== [] => 'Not allowed to load',
            default => '',
        };
    }

    /** What nobody has allowed for an ad that is on, or refused; empty when there is nothing. */
    private function missingLine(object $ad): string
    {
        if ($this->blocked($ad) === '') {
            return '';
        }

        $missing = $this->approvals->missing($ad->data);

        return implode('. ', array_filter([
            $missing['waiting'] === [] ? '' : 'To allow: '.Words::some($missing['waiting']),
            $missing['refused'] === [] ? '' : 'Refused: '.Words::some($missing['refused']),
        ]));
    }

    /** @param  array<int, list<string>>  $byHand */
    private static function place(object $ad, array $byHand): string
    {
        if ($ad->area !== 'hand') {
            return Placement::words($ad->data);
        }

        return isset($byHand[$ad->id]) ? 'Placed by hand: '.Words::some($byHand[$ad->id]) : 'Not placed yet';
    }

    /** @return array<int, list<string>> where each ad was placed by hand, by ad id */
    private static function byHand(): array
    {
        $places = [];

        foreach (AdStore::placedByHand() as $card) {
            $places[(int) $card->ad_id][] = $card->region ?? 'an article';
        }

        return array_map(static fn (array $names): array => array_values(array_unique($names)), $places);
    }

    /**
     * @param  array<int, array{views: int, clicks: int}>  $counts
     * @param  array<int, list<string>>  $byHand
     */
    private function adRow(object $ad, array $counts, array $byHand): Row
    {
        [$state, $words] = self::status($ad);
        $views = $counts[$ad->id]['views'] ?? 0;
        $clicks = $counts[$ad->id]['clicks'] ?? 0;
        $note = $state === 'on' || $words === 'Off' ? $this->blocked($ad) : $words;

        return new Row((string) $ad->id, [
            'name' => Cell::text($ad->name),
            // The switch says on or off; only what it can't say stands beside the place.
            'place' => Cell::text(self::place($ad, $byHand).($note === '' ? '' : " · {$note}")),
            'live' => Cell::onOff($ad->live),
            'views' => Cell::number($views),
            'clicks' => Cell::number($clicks),
            'rate' => Cell::text(self::percent($views, $clicks)),
        ], [$ad->live ? 'enable' : 'disable']);
    }

    /** @return array<string, Figure> */
    private static function totals(?AreaPeriod $period, ?int $adId): array
    {
        $period ??= self::defaultPeriod();
        $now = Counter::total($period->start, $period->end, $adId);
        $before = Counter::total($period->compareStart, $period->compareEnd, $adId);

        // Nothing counted in either: the block says so in words instead of a row of zeros.
        if ($now['views'] + $now['clicks'] + $before['views'] + $before['clicks'] === 0) {
            return [];
        }

        $rate = $now['views'] === 0 ? 0.0 : $now['clicks'] / $now['views'];
        $was = $before['views'] === 0 ? 0.0 : $before['clicks'] / $before['views'];

        return [
            'views' => Figure::number($now['views'], self::change($now['views'], $before['views'])),
            'clicks' => Figure::number($now['clicks'], self::change($now['clicks'], $before['clicks'])),
            'rate' => Figure::percent($rate, self::change($rate, $was)),
        ];
    }

    /** The last 30 days, where Teme gives no period, as on Home. */
    private static function defaultPeriod(): AreaPeriod
    {
        $day = static fn (int $ago): string => gmdate('Y-m-d', time() - $ago * 86400);

        return new AreaPeriod(AreaPeriod::LAST_30_DAYS, $day(29), $day(0), $day(59), $day(30));
    }

    private static function change(int|float $now, int|float $before): ?float
    {
        return $before > 0 ? ($now - $before) / $before : null;
    }

    private static function days(?AreaPeriod $period, ?int $adId): Chart
    {
        $period ??= self::defaultPeriod();
        $now = self::grouped($period->start, $period->end, $period->unit, $adId);
        $before = array_values(self::grouped($period->compareStart, $period->compareEnd, $period->unit, $adId));
        $labels = array_keys($now);
        $compare = array_map(static fn (int $at): int => $before[$at]['views'] ?? 0, array_keys($labels));

        return new Chart(
            array_map(strval(...), $labels),
            ['views' => array_column($now, 'views'), 'clicks' => array_column($now, 'clicks')],
            ['views' => $compare],
        );
    }

    /**
     * Counts by the chart's unit, with a zero for each that had none. Counts are kept by day, so one day is
     * one point.
     *
     * @return array<string, array{views: int, clicks: int}>
     */
    private static function grouped(string $from, string $to, string $unit, ?int $adId): array
    {
        $counts = Counter::byDay($from, $to, $adId);
        $groups = [];

        for ($day = new DateTimeImmutable($from), $last = new DateTimeImmutable($to); $day <= $last; $day = $day->modify('+1 day')) {
            $label = match ($unit) {
                AreaPeriod::UNIT_WEEK => $day->modify('monday this week')->format('Y-m-d'),
                AreaPeriod::UNIT_MONTH => $day->format('Y-m'),
                default => $day->format('Y-m-d'),
            };
            $one = $counts[$day->format('Y-m-d')] ?? ['views' => 0, 'clicks' => 0];
            $groups[$label] = ['views' => ($groups[$label]['views'] ?? 0) + $one['views'], 'clicks' => ($groups[$label]['clicks'] ?? 0) + $one['clicks']];
        }

        return $groups;
    }

    /** How each version did over 30 days, for an ad that tries others. */
    private static function versionsLine(object $ad): string
    {
        if (($ad->data['try_versions'] ?? false) !== true) {
            return '';
        }

        $lines = [];

        foreach (Counter::byVersion($ad->id, gmdate('Y-m-d', time() - 29 * 86400), gmdate('Y-m-d')) as $letter => $count) {
            $name = $letter === 'a' ? 'its own code' : 'other version '.(ord($letter) - ord('a'));
            $lines[] = $name.' '.self::percent($count['views'], $count['clicks']).' of '.number_format($count['views']);
        }

        return $lines === [] ? '' : 'Clicked, last 30 days: '.implode(', ', $lines);
    }

    private static function percent(int $views, int $clicks): string
    {
        return $views === 0 ? '–' : number_format($clicks / $views * 100, 2).'%';
    }

    /** @return array<int, array{views: int, clicks: int}> */
    private static function lastThirtyDays(): array
    {
        return Counter::byAd(gmdate('Y-m-d', time() - 29 * 86400), gmdate('Y-m-d'));
    }

    private function duplicate(object $ad): void
    {
        $base = mb_substr($ad->name, 0, 105);

        for ($name = "{$base} (copy)", $n = 2; AdStore::idNamed($name) !== null; $n++) {
            $name = "{$base} (copy {$n})";
        }

        // A copy starts off, so nothing shows twice before someone has looked at it.
        AdStore::save(null, $name, false, $ad->data, new DateTimeZone($this->site->timeZone()));
    }
}
