<?php

declare(strict_types=1);

namespace KraftySprouts\AdPlacr\Admin;

use KraftySprouts\AdPlacr\Ads\Ad;

/**
 * One ad's form, as teme-plugin.json declares it. A field that only some places need shows only for them.
 */
final class AdForm
{
    private const array SIZES = ['any' => 'Fits any space', '300x250' => '300x250', '300x600' => '300x600', '336x280' => '336x280', '160x600' => '160x600', '320x50' => '320x50', '320x100' => '320x100', '728x90' => '728x90', '970x90' => '970x90', '970x250' => '970x250'];

    /** What the question mark beside a field opens, by the field's key: at most 600 characters each. */
    private const array HELP = [
        'size' => "The size your ad network gave the ad, width by height.\nIt doesn’t resize the ad. When you add an Ad card to one of your theme’s spaces, the ads that fit it are listed first.",
        'own_mobile' => "Tick it when your ad network gave you a second code for phones. Phones then get that code, and everyone else gets the first.\nLeave it off when one code is for every screen, as most are now.",
        'try_versions' => "Use it to compare two or more ads in the same place, such as a red banner and a blue one. Each time a page is drawn, one of them is picked, and Statistics counts each on its own.\nLeave it off for an ordinary ad.",
        'area' => "Inside articles: placed for you in every article, such as after paragraph 3. Right for most ads.\nTheme ad space, or by hand: only where you add an Ad card yourself.\nBetween articles in lists: on the front page, categories and other lists.\nStuck to the screen: a bar or side ad that stays in view.\nWhole site: the top or bottom of every page, or code for the page’s head.",
        'spot_article' => "After or before says which side of the paragraph the ad goes on. With paragraph 3, Before puts it between 2 and 3, and After puts it between 3 and 4.\nEvery few paragraphs repeats the ad down the article.\nNear the end is just before the last paragraph, in articles of three paragraphs or more.",
        'spot_page' => 'In the page’s head is for code nobody sees, such as a site check or an ad network’s automatic ads. The other spots show the ad on the page.',
        'count_from' => "The start: 3 is the third paragraph from the top. Leave it here for most ads.\nThe end: 3 is the third paragraph from the bottom. Use it to keep an ad close to the end of articles of any length.",
        'min_length' => "Short lines, such as a one-line introduction, count as paragraphs too. With 80 here, a paragraph of fewer than 80 characters isn’t counted, so the ad lands after a real one.\nUse 1 to skip only blank lines.",
        'heading_level' => '2 is the usual heading inside an article, and 3 is a smaller one under it. The article’s own title isn’t counted.',
        'limit' => "Tick it to choose by content type, language, category, tag or address. What you fill in works together: with a category and a language, an article needs both.\nIn one box, any of the ones you choose is enough. A Never box always wins.",
        'only_paths' => "The part of the address after your site’s name. /reviews/ matches every address with /reviews/ in it. Capital letters make no difference.",
        'devices' => 'The width of the screen decides which one a visitor has. You can change the widths in Ad Placr’s Settings.',
    ];

    /** @return list<array<string, mixed>> */
    public static function sections(): array
    {
        return [
            ['id' => 'code', 'label' => 'Ad code', 'preview' => 'ad-preview', 'fields' => self::code()],
            ['id' => 'where', 'label' => 'Where it appears', 'fields' => [self::area()]],
            ['id' => 'spot', 'label' => 'Exact spot', 'preview' => 'place-sketch', 'fields' => [...self::spot(), ...self::space()]],
            ['id' => 'limits', 'label' => 'Limit where it shows', 'fields' => self::limits()],
            ['id' => 'when', 'label' => 'When it shows', 'side' => true, 'fields' => [
                self::field('live', 'boolean', 'On', 'Off, nobody sees it.', ['default' => false]),
                self::field('start', 'datetime', 'Start', 'In your site’s time zone. Empty means no limit.'),
                self::field('end', 'datetime', 'End'),
            ]],
            ['id' => 'devices', 'label' => 'Devices', 'side' => true, 'fields' => [
                self::field('devices', 'multiselect', 'Show on', 'None ticked means all of them.', [
                    'options' => ['desktop' => 'Desktop', 'tablet' => 'Tablet', 'mobile' => 'Phone'], 'default' => Ad::DEVICES,
                ]),
            ]],
            ['id' => 'notes', 'label' => 'Private note', 'side' => true, 'fields' => [
                self::field('note', 'textarea', 'Note', 'Such as who bought it. Only people who manage ads see this.', ['maxLength' => 1000]),
            ]],
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function code(): array
    {
        $trying = ['try_versions' => true];

        return [
            self::field('name', 'text', 'Name', 'Only you see this.', ['required' => true, 'maxLength' => 120, 'layout' => ['width' => 'half']]),
            self::field('size', 'select', 'Size', 'Helps you pick an ad that fits one of your theme’s spaces.', ['options' => self::SIZES, 'default' => 'any', 'layout' => ['width' => 'half']]),
            ...self::version(['layout' => ['above' => [['kind' => 'note', 'text' => 'Paste the code from your ad network, and save. Teme then lists the websites the ad loads from, for you to allow.']]]]),
            self::field('try_versions', 'boolean', 'Try other versions of this ad', 'Shows one version or another, to see which does better.', ['default' => false]),
            self::number('weight', 'Show the code above this often', 1, 100, 50, 'Next to the numbers of the other versions: 60 here and 40 there is six times in ten.', ['visibleWhen' => $trying, 'layout' => ['look' => 'slider']]),
            self::field('others', 'repeater', 'Other versions', 'Teme keeps a drawn page for everyone, so the version changes when a page is drawn again.', [
                'visibleWhen' => $trying, 'itemLabel' => 'Other version', 'minItems' => 1, 'maxItems' => Ad::MOST_VERSIONS - 1, 'default' => [['code' => '', 'own_mobile' => false, 'weight' => 50]],
                'fields' => [...self::version(), self::number('weight', 'Show it this often', 1, 100, 50, null, ['layout' => ['look' => 'slider']])],
            ]),
        ];
    }

    /**
     * One version's code, and its code for phones once asked for.
     *
     * @param  array<string, mixed>  $more  for the code box
     *
     * @return list<array<string, mixed>>
     */
    private static function version(array $more = []): array
    {
        return [
            self::field('code', 'code', 'Ad code', null, ['scripts' => true] + $more),
            self::field('own_mobile', 'boolean', 'Use different code on phones', null, ['default' => false]),
            self::field('mobile_code', 'code', 'Code for phones', null, ['scripts' => true, 'visibleWhen' => ['own_mobile' => true]]),
        ];
    }

    /** @return array<string, mixed> */
    private static function area(): array
    {
        return self::field('area', 'select', 'Place', 'With “Theme ad space, or by hand”, the ad shows only after you add an Ad card for it: in Structure › Regions for a theme space, or in the editor for one article.', [
            'options' => ['article' => 'Inside articles', 'hand' => 'Theme ad space, or by hand', 'lists' => 'Between articles in lists', 'fixed' => 'Stuck to the screen', 'page' => 'Whole site'],
            'default' => 'article',
            'layout' => ['look' => 'pictures', 'pictures' => ['article' => 'art/places/article.svg', 'hand' => 'art/places/hand.svg', 'lists' => 'art/places/lists.svg', 'fixed' => 'art/places/fixed.svg', 'page' => 'art/places/page.svg']],
        ]);
    }

    /**
     * How the ad sits in its spot. The alignment always shows, so the section and its sketch stay for an ad
     * placed by hand; the space doesn't for one stuck to the screen, which has nothing around it.
     *
     * @return list<array<string, mixed>>
     */
    private static function space(): array
    {
        $around = ['visibleWhen' => ['area' => ['article', 'hand', 'lists', 'page']], 'layout' => ['width' => 'third']];

        return [
            self::field('alignment', 'select', 'Alignment', null, [
                'options' => ['none' => 'As the code sets it', 'left' => 'Left', 'center' => 'Center', 'right' => 'Right'], 'default' => 'center', 'layout' => ['width' => 'third'],
            ]),
            self::number('space_above', 'Space above', 0, 200, 24, 'In pixels.', $around),
            self::number('space_below', 'Space below', 0, 200, 24, 'In pixels.', $around),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function spot(): array
    {
        $article = ['area' => 'article'];
        $lists = ['area' => 'lists'];
        $page = ['area' => 'page'];
        $paragraphs = ['after_p', 'before_p'];

        return [
            self::field('spot_article', 'select', 'Spot', null, [
                'options' => [
                    'after_p' => 'After a paragraph', 'before_p' => 'Before a paragraph', 'every_p' => 'Every few paragraphs',
                    'before_h' => 'Before a heading', 'after_h' => 'After a heading',
                    'before_b' => 'Before a picture, list, table or quote', 'after_b' => 'After a picture, list, table or quote',
                    'near_end' => 'Near the end', 'start' => 'Before the whole article', 'end' => 'After the whole article',
                ],
                'default' => 'after_p', 'visibleWhen' => $article,
            ]),
            self::field('spot_lists', 'select', 'Spot', null, ['options' => ['after_i' => 'After an article in the list', 'every_i' => 'Every few articles'], 'default' => 'after_i', 'visibleWhen' => $lists]),
            self::field('spot_fixed', 'select', 'Spot', 'It stays in view as people scroll, and has a close button. Only one ad shows at each edge.', [
                'options' => ['bar_bottom' => 'Bar along the bottom', 'bar_top' => 'Bar along the top', 'rail_left' => 'Left side, wide screens only', 'rail_right' => 'Right side, wide screens only'],
                'default' => 'bar_bottom', 'visibleWhen' => ['area' => 'fixed'],
            ]),
            self::field('spot_page', 'select', 'Spot', null, [
                'options' => ['top' => 'Top of every page', 'under_title' => 'Under the article’s title', 'region' => 'Next to one of my theme’s regions', 'bottom' => 'Bottom of every page', 'head' => 'In the page’s head, not visible'],
                'default' => 'top', 'visibleWhen' => $page,
            ]),
            self::field('block', 'select', 'Which kind', null, [
                'options' => ['image' => 'Picture', 'gallery' => 'Gallery', 'video' => 'Video', 'list' => 'List', 'table' => 'Table', 'quote' => 'Quote'],
                'default' => 'image', 'visibleWhen' => $article + ['spot_article' => ['before_b', 'after_b']], 'layout' => ['width' => 'half'],
            ]),
            self::number('block_nth', 'Which one', 1, Ad::FURTHEST, 1, '1 is the first of its kind.', ['visibleWhen' => $article + ['spot_article' => ['before_b', 'after_b']], 'layout' => ['width' => 'half']]),
            self::number('heading_nth', 'Which heading', 1, Ad::FURTHEST, 1, '1 is the first of that level.', ['visibleWhen' => $article + ['spot_article' => ['before_h', 'after_h']], 'layout' => ['width' => 'half']]),
            self::number('heading_level', 'Heading level', 2, 6, 2, null, ['visibleWhen' => $article + ['spot_article' => ['before_h', 'after_h']], 'layout' => ['width' => 'half']]),
            self::number('paragraph', 'Paragraph number', 1, Ad::FURTHEST, 2, 'An article with fewer paragraphs shows no ad.', ['visibleWhen' => $article + ['spot_article' => $paragraphs], 'layout' => ['width' => 'half']]),
            self::field('count_from', 'select', 'Counted from', 'From the end, 1 is the last paragraph, however long the article is.', ['options' => ['start' => 'The start', 'end' => 'The end'], 'default' => 'start', 'visibleWhen' => $article + ['spot_article' => $paragraphs], 'layout' => ['width' => 'half']]),
            self::number('paragraph_step', 'Paragraphs between ads', 1, Ad::FURTHEST, 4, null, ['visibleWhen' => $article + ['spot_article' => 'every_p'], 'layout' => ['width' => 'half']]),
            self::number('most', 'At most, in one article', 1, 10, 3, null, ['visibleWhen' => $article + ['spot_article' => 'every_p'], 'layout' => ['width' => 'half']]),
            self::number('item', 'Article number', 1, 100, 4, 'Never after the last one in a list.', ['visibleWhen' => $lists + ['spot_lists' => 'after_i'], 'layout' => ['width' => 'half']]),
            self::number('item_step', 'Articles between ads', 1, 50, 5, null, ['visibleWhen' => $lists + ['spot_lists' => 'every_i'], 'layout' => ['width' => 'half']]),
            self::number('most_items', 'At most, on one page', 1, 5, 3, null, ['visibleWhen' => $lists + ['spot_lists' => 'every_i'], 'layout' => ['width' => 'half']]),
            self::number('min_length', 'Skip paragraphs shorter than', 0, 1000, 0, 'Characters. 0 counts every paragraph.', ['visibleWhen' => $article + ['spot_article' => ['after_p', 'before_p', 'every_p']], 'layout' => ['width' => 'half']]),
            self::field('lists', 'multiselect', 'On these lists', null, [
                'options' => ['latest' => 'Home and latest articles', 'terms' => 'Categories and tags', 'people' => 'Authors and dates', 'search' => 'Search results'],
                'default' => ['latest', 'terms', 'people'], 'visibleWhen' => $lists,
            ]),
            self::field('region', 'region', 'Region', 'From the theme your site uses now.', ['visibleWhen' => $page + ['spot_page' => 'region'], 'layout' => ['width' => 'half']]),
            self::field('region_side', 'select', 'Side', null, ['options' => ['after' => 'After it', 'before' => 'Before it'], 'default' => 'after', 'visibleWhen' => $page + ['spot_page' => 'region'], 'layout' => ['width' => 'half']]),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function limits(): array
    {
        $on = ['visibleWhen' => ['limit' => true], 'layout' => ['width' => 'half']];
        $terms = static fn (string $key, string $taxonomy, string $label): array => self::field($key, 'terms', $label, null, ['taxonomy' => $taxonomy] + $on);

        return [
            self::field('limit', 'boolean', 'Show it only in some places', 'Off, it shows everywhere its place exists. An ad placed by hand shows where you put it, whatever this says.', ['default' => false]),
            self::field('types', 'types', 'Content types', 'None chosen means all.', $on),
            self::field('languages', 'multiselect', 'Languages', 'None chosen means all.', ['choices' => 'plugin'] + $on),
            $terms('only_categories', 'category', 'Only in these categories'),
            $terms('never_categories', 'category', 'Never in these categories'),
            $terms('only_tags', 'tag', 'Only with these tags'),
            $terms('never_tags', 'tag', 'Never with these tags'),
            self::field('only_paths', 'textarea', 'Only addresses that contain', 'One on each line, such as /reviews/.', ['maxLength' => 2000] + $on),
            self::field('never_paths', 'textarea', 'Never addresses that contain', 'One on each line, such as /sponsored/.', ['maxLength' => 2000] + $on),
        ];
    }

    /**
     * @param  array<string, mixed>  $more
     *
     * @return array<string, mixed>
     */
    private static function field(string $key, string $type, string $label, ?string $description = null, array $more = []): array
    {
        if (isset(self::HELP[$key])) {
            $more['layout'] = ($more['layout'] ?? []) + ['help' => self::HELP[$key]];
        }

        return ['key' => $key, 'type' => $type, 'label' => $label] + ($description === null ? [] : ['description' => $description]) + $more;
    }

    /**
     * @param  array<string, mixed>  $more
     *
     * @return array<string, mixed>
     */
    private static function number(string $key, string $label, int $min, int $max, int $default, ?string $description = null, array $more = []): array
    {
        return self::field($key, 'number', $label, $description, ['min' => $min, 'max' => $max, 'default' => $default] + $more);
    }
}
