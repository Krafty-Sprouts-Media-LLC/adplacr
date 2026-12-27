<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Ads;

use Teme\Contracts\Insertions\ArticleFacts;
use Teme\Contracts\Insertions\PageFacts;

/**
 * What the rules may ask of the page being drawn, whichever way Teme told us about it.
 */
final readonly class PageBeingDrawn
{
    /**
     * @param  array<string, list<string>>  $terms  term IDs by taxonomy
     */
    public function __construct(
        public string $kind,
        public ?string $type,
        public string $language,
        public string $path,
        public array $terms,
    ) {}

    public static function article(ArticleFacts $article): self
    {
        return new self('article', $article->type, $article->language, $article->path, $article->termIdsByTaxonomy);
    }

    public static function page(PageFacts $page): self
    {
        return new self($page->kind, $page->type, $page->language, $page->path, $page->termIdsByTaxonomy);
    }
}
