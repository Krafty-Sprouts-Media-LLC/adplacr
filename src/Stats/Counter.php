<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Stats;

use Illuminate\Support\Facades\DB;

/**
 * The plugin's own table of daily counts, by ad and version: adds one event, reads totals and days, and
 * removes days past the time they are kept.
 */
final class Counter
{
    /** @param  'impression'|'click'  $event */
    public static function record(string $event, int $adId, string $version, string $day): void
    {
        // One statement, so two visitors at the same moment both count.
        DB::statement(
            'insert into adplacr_counts (ad_id, version, day, views, clicks) values (?, ?, ?, ?, ?) '
            .'on conflict (ad_id, day, version) do update set '
            .'views = adplacr_counts.views + excluded.views, clicks = adplacr_counts.clicks + excluded.clicks',
            [$adId, $version, $day, $event === 'impression' ? 1 : 0, $event === 'click' ? 1 : 0],
        );
    }

    /** Removes every day before the cutoff (a `Y-m-d` date). */
    public static function pruneBefore(string $cutoff): int
    {
        return DB::table('adplacr_counts')->where('day', '<', $cutoff)->delete();
    }

    /**
     * @return array{views: int, clicks: int} between two days, both counted; of one ad, or of all
     */
    public static function total(string $from, string $to, ?int $adId = null): array
    {
        $row = DB::table('adplacr_counts')->whereBetween('day', [$from, $to])
            ->when($adId !== null, static fn ($q) => $q->where('ad_id', $adId))
            ->selectRaw('coalesce(sum(views), 0) as views, coalesce(sum(clicks), 0) as clicks')->first();

        return ['views' => (int) $row?->views, 'clicks' => (int) $row?->clicks];
    }

    /**
     * @return array<int, array{views: int, clicks: int}> by ad id; an ad with none is missing
     */
    public static function byAd(string $from, string $to): array
    {
        return DB::table('adplacr_counts')->whereBetween('day', [$from, $to])->groupBy('ad_id')
            ->selectRaw('ad_id, sum(views) as views, sum(clicks) as clicks')->get()
            ->mapWithKeys(static fn (object $row): array => [(int) $row->ad_id => ['views' => (int) $row->views, 'clicks' => (int) $row->clicks]])->all();
    }

    /**
     * @return array<string, array{views: int, clicks: int}> one ad's counts by version letter
     */
    public static function byVersion(int $adId, string $from, string $to): array
    {
        return DB::table('adplacr_counts')->where('ad_id', $adId)->whereBetween('day', [$from, $to])->groupBy('version')->orderBy('version')
            ->selectRaw('version, sum(views) as views, sum(clicks) as clicks')->get()
            ->mapWithKeys(static fn (object $row): array => [(string) $row->version => ['views' => (int) $row->views, 'clicks' => (int) $row->clicks]])->all();
    }

    /**
     * @return array<string, array{views: int, clicks: int}> by day, `Y-m-d`; a day with none is missing
     */
    public static function byDay(string $from, string $to, ?int $adId = null): array
    {
        return DB::table('adplacr_counts')->whereBetween('day', [$from, $to])
            ->when($adId !== null, static fn ($q) => $q->where('ad_id', $adId))->groupBy('day')
            ->selectRaw('day, sum(views) as views, sum(clicks) as clicks')->get()
            ->mapWithKeys(static fn (object $row): array => [substr((string) $row->day, 0, 10) => ['views' => (int) $row->views, 'clicks' => (int) $row->clicks]])->all();
    }

    public static function firstDay(): ?string
    {
        $day = DB::table('adplacr_counts')->min('day');

        return $day === null ? null : substr((string) $day, 0, 10);
    }
}
