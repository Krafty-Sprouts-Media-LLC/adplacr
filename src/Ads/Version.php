<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Ads;

/**
 * One version of an ad: its code, optional code for phones and how often it is chosen.
 * The id is its letter, a for the first; statistics are kept by it.
 */
final readonly class Version
{
    public function __construct(
        public string $id,
        public string $code,
        public string $mobileCode,
        public int $weight,
    ) {}
}
