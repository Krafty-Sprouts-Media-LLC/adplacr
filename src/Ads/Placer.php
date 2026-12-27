<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Ads;

use Closure;
use Teme\Contracts\Insertions\ArticleFacts;
use Teme\Contracts\Insertions\Insertion;
use Teme\Contracts\Insertions\PageFacts;
use Teme\Contracts\Insertions\PageInsertion;

/**
 * Turns the ads that are on into what Teme should draw on one page: those whose rules fit it, each with
 * the version chosen for this draw.
 */
final class Placer
{
    /**
     * @param  list<Ad>  $ads
     * @param  Closure(int): int|null  $roll  see Chooser::choose()
     *
     * @return list<Insertion>
     */
    public static function article(array $ads, Look $look, ArticleFacts $article, ?Closure $roll = null): array
    {
        $page = PageBeingDrawn::article($article);
        $insertions = [];

        foreach ($ads as $ad) {
            $at = Placement::inArticle($ad);

            if ($at !== null && $ad->rules->allow($page)) {
                $insertions[] = new Insertion('adplacr.ad-'.$ad->id, $at, (new Renderer($look))->render($ad, Chooser::choose($ad, $roll)));
            }
        }

        return $insertions;
    }

    /**
     * @param  list<Ad>  $ads
     * @param  Closure(int): int|null  $roll
     *
     * @return list<PageInsertion>
     */
    public static function page(array $ads, Look $look, PageFacts $facts, ?Closure $roll = null): array
    {
        $page = PageBeingDrawn::page($facts);
        $insertions = [];

        foreach ($ads as $ad) {
            $at = Placement::onPage($ad, $facts->kind, $look->mobileMax);

            if ($at !== null && $ad->rules->allow($page)) {
                $html = (new Renderer($look))->render($ad, Chooser::choose($ad, $roll), $ad->area !== 'fixed');
                $insertions[] = new PageInsertion('adplacr.page-'.$ad->id, $at, $html);
            }
        }

        return $insertions;
    }
}
