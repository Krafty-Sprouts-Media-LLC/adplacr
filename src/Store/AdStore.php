<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Store;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use KraftySprouts\AdPlacr\Ads\Ad;
use Throwable;

/**
 * The plugin's own tables of ads and of the cards that place them by hand. Every query on them is here.
 */
final class AdStore
{
    /**
     * The ads that are on, inside their dates, and have something to show.
     *
     * @param  list<string>  $areas
     *
     * @return list<Ad> oldest first
     */
    public static function showing(array $areas): array
    {
        $rows = self::now()->whereIn('area', $areas)->orderBy('id')->get(['id', 'name', 'data']);

        return array_values(array_filter($rows->map(self::ad(...))->all()));
    }

    /** One ad, only while it is showing. */
    public static function showingOne(int $id): ?Ad
    {
        $row = self::now()->where('id', $id)->first(['id', 'name', 'data']);

        return $row === null ? null : self::ad($row);
    }

    /**
     * @return list<object{id: int, name: string, live: bool, area: string, data: array<string, mixed>, starts_at: ?string, ends_at: ?string}>
     */
    public static function all(string $search = ''): array
    {
        $rows = DB::table('adplacr_ads')->orderBy('name')->orderBy('id');

        if ($search !== '') {
            $rows->where('name', 'ilike', '%'.addcslashes($search, '%_\\').'%');
        }

        return array_values($rows->get()->map(self::row(...))->all());
    }

    /**
     * @return object{id: int, name: string, live: bool, area: string, data: array<string, mixed>, starts_at: ?string, ends_at: ?string}|null
     */
    public static function find(string $id): ?object
    {
        $row = ctype_digit($id) && strlen($id) < 19 ? DB::table('adplacr_ads')->where('id', (int) $id)->first() : null;

        return $row === null ? null : self::row($row);
    }

    /** The id of the ad with this name, whatever its letter case. */
    public static function idNamed(string $name): ?int
    {
        $id = DB::table('adplacr_ads')->whereRaw('lower(name) = lower(?)', [trim($name)])->value('id');

        return $id === null ? null : (int) $id;
    }

    public static function count(): int
    {
        return DB::table('adplacr_ads')->count();
    }

    public static function countOn(): int
    {
        return self::now()->count();
    }

    /**
     * Stores an ad and answers its id.
     *
     * @param  array<string, mixed>  $data  the form's values, without the name and whether it is on
     */
    public static function save(?int $id, string $name, bool $live, array $data, DateTimeZone $zone): int
    {
        $row = [
            'name' => $name,
            'live' => $live,
            'area' => is_string($data['area'] ?? null) ? $data['area'] : 'article',
            'data' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'starts_at' => self::moment($data['start'] ?? null, $zone)?->format('c'),
            'ends_at' => self::moment($data['end'] ?? null, $zone)?->format('c'),
            'updated_at' => gmdate('c'),
        ];

        if ($id === null) {
            return (int) DB::table('adplacr_ads')->insertGetId($row + ['created_at' => gmdate('c')]);
        }

        DB::table('adplacr_ads')->where('id', $id)->update($row);

        return $id;
    }

    /** @param  list<int>  $ids */
    public static function turn(array $ids, bool $on): void
    {
        DB::table('adplacr_ads')->whereIn('id', $ids)->update(['live' => $on, 'updated_at' => gmdate('c')]);
    }

    /** @param  list<int>  $ids */
    public static function delete(array $ids): void
    {
        DB::table('adplacr_ads')->whereIn('id', $ids)->delete();
        DB::table('adplacr_counts')->whereIn('ad_id', $ids)->delete();
        DB::table('adplacr_cards')->whereIn('ad_id', $ids)->delete();
    }

    /** Whether an ad that is on started or ended between two moments (Unix time). */
    public static function changedBetween(int $from, int $to): bool
    {
        $between = [gmdate('c', $from), gmdate('c', $to)];

        return DB::table('adplacr_ads')->where('live', true)
            ->where(static fn (Builder $q): Builder => $q->whereBetween('starts_at', $between)->orWhereBetween('ends_at', $between))
            ->exists();
    }

    /** Whether any ad was placed by hand. */
    public static function hasCards(): bool
    {
        return DB::table('adplacr_cards')->exists();
    }

    /** Remembers that a card placed this ad. */
    public static function cardPlaced(string $itemId, string $cardId, int $adId, ?string $region, ?string $theme): void
    {
        DB::table('adplacr_cards')->upsert(
            [['item_id' => $itemId, 'card_id' => $cardId, 'ad_id' => $adId, 'region' => $region, 'theme' => $theme]],
            ['item_id', 'card_id'],
            ['ad_id', 'region', 'theme'],
        );
    }

    /** @param  list<string>  $cardIds */
    public static function cardsGone(string $itemId, array $cardIds): void
    {
        DB::table('adplacr_cards')->where('item_id', $itemId)->whereIn('card_id', $cardIds)->delete();
    }

    /**
     * Where ads were placed by hand: the theme's spaces, then the articles.
     *
     * @return list<object{ad_id: int, name: string, item_id: string, region: ?string, theme: ?string}>
     */
    public static function placedByHand(int $most = 200): array
    {
        /** @var list<object{ad_id: int, name: string, item_id: string, region: ?string, theme: ?string}> */
        return DB::table('adplacr_cards')->join('adplacr_ads', 'adplacr_ads.id', '=', 'adplacr_cards.ad_id')
            ->orderByRaw('region is null')->orderBy('theme')->orderBy('region')->orderBy('name')->limit($most)
            ->get(['adplacr_cards.ad_id', 'adplacr_ads.name', 'adplacr_cards.item_id', 'adplacr_cards.region', 'adplacr_cards.theme'])->all();
    }

    /** @return list<int> the slots of 0.2.0 already brought over */
    public static function movedSlots(): array
    {
        return array_values(array_map(intval(...), DB::table('adplacr_moved')->pluck('slot')->all()));
    }

    public static function slotMoved(int $slot, int $adId): void
    {
        DB::table('adplacr_moved')->insert(['slot' => $slot, 'ad_id' => $adId]);
        DB::statement(
            'insert into adplacr_counts (ad_id, version, day, views, clicks) '
            .'select ?, right(version, 1), day, impressions, clicks from adplacr_daily where slot = ? on conflict do nothing',
            [$adId, $slot],
        );
    }

    /** A date and time as the form gives it, in the site's time zone; null when empty or unreadable. */
    public static function moment(mixed $value, DateTimeZone $zone): ?DateTimeImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return new DateTimeImmutable(trim($value), $zone);
        } catch (Throwable) {
            return null;
        }
    }

    private static function now(): Builder
    {
        $now = gmdate('c');

        return DB::table('adplacr_ads')->where('live', true)
            ->where(static fn (Builder $q): Builder => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(static fn (Builder $q): Builder => $q->whereNull('ends_at')->orWhere('ends_at', '>', $now));
    }

    private static function ad(object $row): ?Ad
    {
        return Ad::from((int) $row->id, (string) $row->name, self::data($row->data));
    }

    /**
     * @return object{id: int, name: string, live: bool, area: string, data: array<string, mixed>, starts_at: ?string, ends_at: ?string}
     */
    private static function row(object $row): object
    {
        return (object) [
            'id' => (int) $row->id,
            'name' => (string) $row->name,
            'live' => (bool) $row->live,
            'area' => (string) $row->area,
            'data' => self::data($row->data),
            'starts_at' => $row->starts_at === null ? null : (string) $row->starts_at,
            'ends_at' => $row->ends_at === null ? null : (string) $row->ends_at,
        ];
    }

    /** @return array<string, mixed> */
    private static function data(mixed $json): array
    {
        $data = is_string($json) ? json_decode($json, true) : null;

        return is_array($data) ? AdData::current($data) : [];
    }
}
