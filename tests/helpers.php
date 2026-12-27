<?php

declare(strict_types=1);

use KraftySprouts\AdPlacr\Ads\Ad;
use KraftySprouts\AdPlacr\Ads\PageBeingDrawn;
use Teme\Contracts\Insertions\ArticleFacts;
use Teme\Contracts\Insertions\PageFacts;

/**
 * Test helpers, loaded by tests/bootstrap.php. They live here, not in a Pest.php, because Pest reads
 * the Pest.php of the site it runs from (balafama), never one in a plugin (FINDINGS F-12).
 */

/**
 * What the form saves for an ad with some code, after paragraph 2, with these values replaced.
 *
 * @param  array<string, mixed>  $over
 *
 * @return array<string, mixed>
 */
function adData(array $over = []): array
{
    return $over + ['area' => 'article', 'spot_article' => 'after_p', 'paragraph' => 2, 'versions' => [['code' => '<ins>ad</ins>', 'own_mobile' => false, 'weight' => 50]]];
}

/**
 * @param  array<string, mixed>  $over
 */
function ad(array $over = [], int $id = 1): Ad
{
    return Ad::from($id, "Ad {$id}", adData($over)) ?? throw new RuntimeException('These values make no ad.');
}

/**
 * @param  array<string, list<string>>  $terms  term ids by taxonomy
 */
function article(string $type = 'post', string $language = 'en', array $terms = [], string $path = '/a-story/'): ArticleFacts
{
    return new ArticleFacts('01ARTICLE', $type, $terms, $language, ['u1'], 400, 8, $path);
}

/**
 * @param  array<string, list<string>>  $terms
 */
function pageOf(string $kind, array $terms = [], string $path = '/'): PageFacts
{
    return new PageFacts($kind, $path, 'en', $kind === 'article' ? 'post' : null, null, $terms, [], 1);
}

/**
 * @param  array<string, mixed>  $rules
 */
function allowed(array $rules, ?ArticleFacts $article = null): bool
{
    return ad(['limit' => true] + $rules)->rules->allow(PageBeingDrawn::article($article ?? article()));
}
