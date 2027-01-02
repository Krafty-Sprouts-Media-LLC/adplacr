<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Tools;

use KraftySprouts\AdPlacr\Admin\AdsArea;
use Teme\Contracts\Admin\AreaContext;
use Teme\Contracts\Admin\Row;
use Teme\Contracts\Admin\TableQuery;
use Teme\Contracts\Lists\Cell;
use Teme\Contracts\Site\SiteInfo;
use Teme\Contracts\Tools\ToolCall;
use Teme\Contracts\Tools\ToolHandler;
use Teme\Contracts\Tools\ToolResult;

/**
 * The list-ads tool: the ads as the Ads page lists them, for an app outside the site. It never gives an
 * ad's code.
 */
final readonly class ListAds implements ToolHandler
{
    /** The most ads one answer holds: what the manifest allows, and the most rows an area table gives. */
    public const int MOST = 100;

    public function __construct(private AdsArea $area, private SiteInfo $site) {}

    public function run(ToolCall $call): ToolResult
    {
        $search = is_string($call->input['search'] ?? null) ? trim($call->input['search']) : '';
        $page = is_int($call->input['page'] ?? null) ? $call->input['page'] : 1;
        $found = $this->area->rows('ad', new TableQuery($page, self::MOST, $search, [], null, 'asc'), new AreaContext($call->personId, 'en', $this->site->timeZone()));
        $on = Cell::onOff(true)->value;
        $total = $found->total ?? count($found->rows);

        // Teme's schemas have no lists of objects, so one ad is the same position in each list.
        return new ToolResult(match ($total) {
            0 => $search === '' ? 'There are no ads yet.' : 'No ad has that in its name.',
            1 => 'There is 1 ad.',
            default => "There are {$total} ads.",
        }, [
            'ids' => array_map(static fn (Row $row): int => (int) $row->id, $found->rows),
            'names' => array_map(static fn (Row $row): string => (string) $row->cells['name']->value, $found->rows),
            'places' => array_map(static fn (Row $row): string => (string) $row->cells['place']->value, $found->rows),
            'on' => array_map(static fn (Row $row): bool => $row->cells['live']->value === $on, $found->rows),
            'total' => $total,
        ]);
    }
}
