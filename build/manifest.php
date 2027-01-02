<?php

declare(strict_types=1);

/**
 * Writes the generated parts of teme-plugin.json: everything but the identity keys (name, code, version,
 * requires, author and the like), which stay as they are in the file. Run `php build/manifest.php` after
 * changing this file, src/Settings or src/Admin/AdForm.php; a test fails if the file is out of date.
 */
foreach (['Ads/Read', 'Ads/Version', 'Ads/Rules', 'Ads/Ad', 'Settings/OldSlots', 'Settings/Declaration', 'Admin/AdForm'] as $class) {
    require_once dirname(__DIR__)."/src/{$class}.php";
}

use KraftySprouts\AdPlacr\Admin\AdForm;
use KraftySprouts\AdPlacr\Settings\Declaration;

$path = dirname(__DIR__).'/teme-plugin.json';
$manifest = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
$namespace = 'KraftySprouts\\AdPlacr\\';

$manifest['capabilities'] = ['content.insert', 'pages.insert', 'routes.public', 'jobs', 'admin.code', 'site.scripts', 'tools'];
$manifest['adminApi'] = 1;
$manifest['routes'] = [
    [
        'id' => 'track', 'method' => 'POST', 'path' => '/{code}/track', 'handler' => $namespace.'Stats\\TrackRoute',
        'verify' => ['kind' => 'custom', 'class' => $namespace.'Stats\\BeaconCheck'], 'maxBody' => 2048, 'throttle' => 120,
    ],
];
$manifest['jobs'] = [
    ['key' => 'prune', 'label' => 'Remove old ad statistics', 'tries' => 1],
    ['key' => 'dates', 'label' => 'Start and end ads on time', 'tries' => 1],
    ['key' => 'move-old-ads', 'label' => 'Bring ads over from an older version', 'tries' => 1],
];
$manifest['schedules'] = [['job' => 'prune', 'every' => 'day'], ['job' => 'dates', 'every' => 'fifteen-minutes'], ['job' => 'move-old-ads', 'every' => 'week']];
$manifest['owns'] = ['tables' => ['adplacr_daily', 'adplacr_live', 'adplacr_ads', 'adplacr_counts', 'adplacr_cards', 'adplacr_moved']];
$manifest['hooks'] = ['CardsSaved'];

$figures = [['id' => 'views', 'label' => 'Views', 'format' => 'number'], ['id' => 'clicks', 'label' => 'Clicks', 'format' => 'number'], ['id' => 'rate', 'label' => 'Click rate', 'format' => 'percent']];
$series = [['id' => 'views', 'label' => 'Views'], ['id' => 'clicks', 'label' => 'Clicks']];
$noCounts = 'Nothing counted yet. To start, turn on Count views and clicks in Settings.';
$column = static fn (string $id, string $label, string $kind, bool $sortable = false): array => ['id' => $id, 'label' => $label, 'kind' => $kind] + ($sortable ? ['sortable' => true] : []);

$manifest['contributes'] = [
    'menuForEveryone' => true,
    'permissions' => [['id' => 'manage', 'label' => 'Manage ads', 'description' => 'Create, change and switch ads, and see their statistics.', 'roles' => []]],
    'settingsSections' => Declaration::sections(),
    'settings' => Declaration::settings(),
    'cards' => [[
        'id' => 'ad', 'label' => 'Ad', 'description' => 'One of your ads, in this exact place.', 'icon' => 'megaphone', 'keywords' => ['ad', 'banner', 'advert', 'sponsor'],
        'places' => ['regions', 'articles'],
        'fields' => [['key' => 'ad', 'type' => 'choice', 'label' => 'Ad', 'description' => 'Ads that fit this space come first.', 'required' => true]],
    ]],
    // For ads that place themselves, Placer::counting() asks for it. A card brings it each time, and it reports only the ads marked for counting.
    'scripts' => [['output' => 'insertion:counting', 'file' => 'resources/tracking.js'], ['output' => 'card:ad', 'file' => 'resources/tracking.js']],
    'tools' => [
        [
            'id' => 'list-ads', 'label' => 'List ads', 'effect' => 'read', 'permission' => 'manage',
            'description' => 'Every ad by name, 100 a page: its id, its name, where it goes and whether it is on. One ad is the same position in each list. An ad that is on but can stay blank, or has ended, says so in its place. Never gives the ad code.',
            'input' => ['type' => 'object', 'properties' => [
                'search' => ['type' => 'string', 'maxLength' => 120, 'description' => 'Only ads with this in their name.'],
                'page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 1000, 'description' => 'The page of ads, from 1.'],
            ]],
            'output' => ['type' => 'object', 'properties' => [
                'ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'maxItems' => 100],
                'names' => ['type' => 'array', 'items' => ['type' => 'string'], 'maxItems' => 100],
                'places' => ['type' => 'array', 'items' => ['type' => 'string'], 'maxItems' => 100],
                'on' => ['type' => 'array', 'items' => ['type' => 'boolean'], 'maxItems' => 100],
                'total' => ['type' => 'integer', 'minimum' => 0, 'description' => 'How many ads there are on every page together.'],
            ], 'required' => ['ids', 'names', 'places', 'on', 'total']],
        ],
        [
            'id' => 'switch-ad', 'label' => 'Switch an ad on or off', 'effect' => 'write', 'permission' => 'manage',
            'description' => 'Turns one ad on or off on the whole site. Refuses to turn on an ad with no code. It changes nothing else about the ad.',
            'input' => ['type' => 'object', 'properties' => [
                'id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'The ad’s id, from list-ads.'],
                'on' => ['type' => 'boolean', 'description' => 'True to turn it on, false to turn it off.'],
            ], 'required' => ['id', 'on']],
            'output' => ['type' => 'object', 'properties' => ['id' => ['type' => 'integer'], 'on' => ['type' => 'boolean'], 'changed' => ['type' => 'boolean']], 'required' => ['id', 'on', 'changed']],
        ],
    ],
    'pages' => [
        ['id' => 'place-sketch', 'label' => 'How it looks, roughly', 'icon' => 'layout-template', 'place' => 'form-preview', 'entry' => 'dist/place-sketch.js'],
        ['id' => 'ad-preview', 'label' => 'Preview', 'icon' => 'eye', 'place' => 'form-preview', 'entry' => 'dist/ad-preview.js'],
    ],
    'area' => [
        'label' => 'Ads', 'description' => 'Your ads, where they are and how they do.', 'permission' => 'manage', 'menu' => 'content', 'icon' => 'chart-line',
        'purges' => ['insertions', 'page-insertions'],
        'pages' => [
            ['id' => 'overview', 'label' => 'Overview', 'blocks' => [
                ['type' => 'figures', 'id' => 'totals', 'empty' => $noCounts, 'items' => $figures],
                ['type' => 'figures', 'id' => 'now', 'period' => false, 'items' => [['id' => 'on', 'label' => 'Ads showing now', 'format' => 'number'], ['id' => 'all', 'label' => 'All ads', 'format' => 'number']]],
                ['type' => 'chart', 'id' => 'daily', 'label' => 'Views and clicks', 'kind' => 'line', 'series' => $series],
                ['type' => 'table', 'id' => 'best', 'record' => 'ad', 'perPage' => 5, 'rowActions' => ['edit'], 'columns' => [
                    $column('name', 'Best ads', 'text'), $column('place', 'Place', 'text'), $column('views', 'Views', 'number', true), $column('clicks', 'Clicks', 'number', true), $column('rate', 'Click rate', 'text'),
                ]],
            ]],
            ['id' => 'ads', 'label' => 'Ads', 'blocks' => [
                ['type' => 'table', 'id' => 'ads', 'record' => 'ad', 'search' => true, 'perPage' => 25,
                    'columns' => [
                        $column('name', 'Name', 'text', true), $column('place', 'Place', 'text'), $column('live', 'On', 'switch'),
                        $column('views', 'Views, 30 days', 'number', true), $column('clicks', 'Clicks', 'number', true), $column('rate', 'Click rate', 'text'),
                    ],
                    'filters' => [
                        ['id' => 'status', 'label' => 'Status', 'options' => ['on' => 'On', 'blocked' => 'Needs approval', 'waiting' => 'Not started', 'ended' => 'Ended', 'off' => 'Off']],
                        ['id' => 'area', 'label' => 'Place', 'options' => ['article' => 'Inside articles', 'hand' => 'By hand', 'lists' => 'In lists', 'fixed' => 'Stuck to the screen', 'page' => 'Whole site']],
                    ],
                    'rowActions' => ['edit', 'duplicate', 'enable', 'disable', 'delete'], 'bulkActions' => ['enable', 'disable', 'delete'],
                ],
            ]],
            ['id' => 'places', 'label' => 'Places', 'parts' => 'plugin'],
        ],
        'records' => [[
            'id' => 'ad', 'label' => 'Ad', 'plural' => 'Ads', 'titleField' => 'name', 'transfer' => ['key' => 'name'],
            'sections' => AdForm::sections(),
            'statistics' => ['blocks' => [
                ['type' => 'figures', 'id' => 'ad-totals', 'empty' => $noCounts, 'items' => $figures],
                ['type' => 'chart', 'id' => 'ad-daily', 'label' => 'Views and clicks', 'kind' => 'line', 'series' => $series],
            ]],
        ]],
    ],
];

file_put_contents(
    $path,
    json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n",
);

echo "Wrote teme-plugin.json\n";
