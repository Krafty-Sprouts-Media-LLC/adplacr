<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Ads;

use Dom\HTMLDocument;
use Teme\Contracts\Insertions\ApprovalStates;
use Teme\Contracts\Insertions\WebsiteSuggestions;

/**
 * Finds what Teme leaves out of an ad because nobody has allowed it: the websites its code loads from and
 * the scripts written inside it. It reads what people decided, and decides nothing.
 */
final class Approvals
{
    private const array LOADS = ['script' => WebsiteSuggestions::SCRIPT, 'iframe' => WebsiteSuggestions::FRAME, 'img' => WebsiteSuggestions::IMAGE];

    /** @var array<string, string|null> each answer once, since ads of one network share their website */
    private array $known = [];

    public function __construct(private readonly ApprovalStates $states) {}

    /**
     * @param  array<string, mixed>  $data  the form's values, as stored
     *
     * @return array{waiting: list<string>, refused: list<string>} each a website's name or "a script"; both empty when the ad may load all it names
     */
    public function missing(array $data): array
    {
        $missing = ['waiting' => [], 'refused' => []];

        foreach (Ad::from(0, '', $data)->versions ?? [] as $version) {
            foreach ($this->states($version->code.$version->mobileCode) as [$name, $state]) {
                // One nobody asked about yet is left out of pages just the same.
                if ($state !== ApprovalStates::ALLOWED) {
                    $missing[$state === ApprovalStates::REFUSED ? 'refused' : 'waiting'][] = $name;
                }
            }
        }

        return array_map(static fn (array $names): array => array_values(array_unique($names)), $missing);
    }

    /** @return list<array{string, string|null}> each website and script of this code, with its state */
    private function states(string $code): array
    {
        $found = [];

        if (trim($code) === '') {
            return [];
        }

        $document = HTMLDocument::createFromString('<!DOCTYPE html><html><body>'.$code, LIBXML_NOERROR, 'UTF-8');

        foreach ($document->querySelectorAll('script, iframe[src], img[src]') as $element) {
            $tag = strtolower($element->localName);

            if ($tag === 'script' && ! $element->hasAttribute('src')) {
                $script = (string) $element->textContent;
                $type = strtolower(trim((string) $element->getAttribute('type')));

                // Teme asks about no other type, such as data a script reads.
                if (trim($script) !== '' && in_array($type, ['', 'text/javascript'], true)) {
                    $found[] = ['a script', $this->known['script '.$script] ??= $this->states->script($script)];
                }

                continue;
            }

            $host = self::host((string) $element->getAttribute('src'));

            if ($host !== null) {
                $kind = self::LOADS[$tag];
                $found[] = [$host, $this->known["{$kind} {$host}"] ??= $this->states->website($kind, $host)];
            }
        }

        return $found;
    }

    /** The website an address loads from, or null for one that nobody could allow: not https, or with a port. */
    private static function host(string $address): ?string
    {
        $address = trim($address);
        $parts = parse_url(str_starts_with($address, '//') ? 'https:'.$address : $address);

        return is_array($parts) && strtolower($parts['scheme'] ?? '') === 'https' && ! isset($parts['port']) && isset($parts['host']) ? strtolower($parts['host']) : null;
    }
}
