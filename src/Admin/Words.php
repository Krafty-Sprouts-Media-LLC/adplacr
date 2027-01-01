<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Admin;

/**
 * Small pieces of wording that more than one screen uses.
 */
final class Words
{
    /** @param  array<array-key, string>  $names */
    public static function some(array $names): string
    {
        $names = array_values(array_unique($names));

        return implode(', ', array_slice($names, 0, 5)).(count($names) > 5 ? ' and '.(count($names) - 5).' more' : '');
    }
}
