<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Ads;

/**
 * Where an ad may show. A rule left empty limits nothing, "only" rules must all be met, and one "never"
 * that fits is enough to keep the ad away.
 */
final readonly class Rules
{
    /**
     * @param  list<string>  $types
     * @param  list<string>  $languages  lower-case
     * @param  array<string, list<string>>  $only  term IDs by taxonomy
     * @param  array<string, list<string>>  $never  term IDs by taxonomy
     * @param  list<string>  $onlyPaths
     * @param  list<string>  $neverPaths
     */
    private function __construct(
        private array $types = [],
        private array $languages = [],
        private array $only = [],
        private array $never = [],
        private array $onlyPaths = [],
        private array $neverPaths = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data  the form's values; without `limit` no rule counts
     */
    public static function from(array $data): self
    {
        if (($data['limit'] ?? false) !== true) {
            return new self;
        }

        return new self(
            types: Read::list($data, 'types'),
            languages: array_map(strtolower(...), Read::list($data, 'languages')),
            only: array_filter(['category' => Read::list($data, 'only_categories'), 'tag' => Read::list($data, 'only_tags')]),
            never: array_filter(['category' => Read::list($data, 'never_categories'), 'tag' => Read::list($data, 'never_tags')]),
            onlyPaths: Read::lines($data, 'only_paths'),
            neverPaths: Read::lines($data, 'never_paths'),
        );
    }

    public function allow(PageBeingDrawn $page): bool
    {
        if ($this->types !== [] && ! in_array($page->type, $this->types, true)) {
            return false;
        }

        foreach ($this->only as $taxonomy => $ids) {
            if (array_intersect($ids, $page->terms[$taxonomy] ?? []) === []) {
                return false;
            }
        }

        foreach ($this->never as $taxonomy => $ids) {
            if (array_intersect($ids, $page->terms[$taxonomy] ?? []) !== []) {
                return false;
            }
        }

        return $this->inLanguage($page->language)
            && ($this->onlyPaths === [] || self::holds($page->path, $this->onlyPaths))
            && ! self::holds($page->path, $this->neverPaths);
    }

    /** "en-GB" counts as "en": an ad written for a language suits its regional variants. */
    private function inLanguage(string $language): bool
    {
        $language = strtolower($language);

        return $this->languages === []
            || in_array($language, $this->languages, true)
            || in_array(explode('-', $language)[0], $this->languages, true);
    }

    /** @param  list<string>  $parts */
    private static function holds(string $path, array $parts): bool
    {
        return array_any($parts, static fn (string $part): bool => str_contains(strtolower($path), strtolower($part)));
    }
}
