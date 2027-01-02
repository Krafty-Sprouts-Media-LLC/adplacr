<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Tools;

use KraftySprouts\AdPlacr\Ads\Ad;
use KraftySprouts\AdPlacr\Store\AdStore;
use Teme\Contracts\Cards\CardsChanged;
use Teme\Contracts\Insertions\InsertionsChanged;
use Teme\Contracts\Tools\PreviewsChanges;
use Teme\Contracts\Tools\ToolCall;
use Teme\Contracts\Tools\ToolChange;
use Teme\Contracts\Tools\ToolHandler;
use Teme\Contracts\Tools\ToolPreview;
use Teme\Contracts\Tools\ToolRefused;
use Teme\Contracts\Tools\ToolResult;

/**
 * The switch-ad tool: turns one ad on or off for an app outside the site, as the switch on the Ads page
 * does. Teme shows the caller the preview first.
 */
final readonly class SwitchAd implements PreviewsChanges, ToolHandler
{
    public function __construct(private InsertionsChanged $insertions, private CardsChanged $cards) {}

    public function preview(ToolCall $call): ToolPreview
    {
        $ad = self::ad($call);
        $on = $call->input['on'] === true;
        $word = $on ? 'on' : 'off';

        return $ad->live === $on
            ? ToolPreview::nothing("“{$ad->name}” is already {$word}.")
            : new ToolPreview("Turns “{$ad->name}” {$word}.", [new ToolChange(ToolChange::UPDATE, "Turn the ad “{$ad->name}” {$word}", (string) $ad->id)]);
    }

    public function run(ToolCall $call): ToolResult
    {
        $ad = self::ad($call);
        $on = $call->input['on'] === true;
        $changed = $ad->live !== $on;

        if ($changed) {
            AdStore::turn([$ad->id], $on);
            // The Ads page has Teme do this; a tool says itself that the pages with ads are out of date.
            $this->insertions->notify();
            $this->cards->notify();
        }

        return new ToolResult("“{$ad->name}” is ".($changed ? 'now ' : 'already ').($on ? 'on' : 'off').'.', ['id' => $ad->id, 'on' => $on, 'changed' => $changed]);
    }

    /**
     * @return object{id: int, name: string, live: bool, data: array<string, mixed>}
     *
     * @throws ToolRefused when there is no such ad, or it has no code to turn on
     */
    private static function ad(ToolCall $call): object
    {
        $ad = AdStore::find((string) $call->input['id']);

        if ($ad === null) {
            throw new ToolRefused('No ad has that id. List the ads to see theirs.');
        }

        if ($call->input['on'] === true && ! Ad::hasCode($ad->data)) {
            throw new ToolRefused("“{$ad->name}” has no ad code yet. A person has to paste it before the ad can be turned on.");
        }

        return $ad;
    }
}
