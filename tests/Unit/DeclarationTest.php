<?php

declare(strict_types=1);

use KraftySprouts\AdPlacr\Admin\AdForm;
use KraftySprouts\AdPlacr\Ads\Ad;
use KraftySprouts\AdPlacr\Settings\Declaration;
use KraftySprouts\AdPlacr\Settings\OldSlots;

/** @return array<string, mixed> */
function manifest(): array
{
    return json_decode((string) file_get_contents(dirname(__DIR__, 2).'/teme-plugin.json'), true, flags: JSON_THROW_ON_ERROR);
}

it('keeps teme-plugin.json in step with what the classes declare', function (): void {
    expect(manifest()['contributes']['settings'])->toBe(Declaration::settings())
        ->and(manifest()['contributes']['area']['records'][0]['sections'])->toBe(AdForm::sections());
});

it('offers on the form exactly the spots an ad knows', function (): void {
    $fields = array_column(array_merge(...array_column(AdForm::sections(), 'fields')), null, 'key');

    expect(array_keys($fields['area']['options']))->toEqualCanonicalizing(array_keys(Ad::SPOTS));

    foreach (Ad::SPOTS as $area => $spots) {
        if ($area !== 'hand') {
            expect(array_keys($fields["spot_{$area}"]['options']))->toBe($spots);
        }
    }

    expect(array_keys($fields['block']['options']))->toBe(Ad::BLOCKS);
});

it('shows five settings, and none of the ones kept from 0.2.0', function (): void {
    $shown = array_filter(Declaration::settings(), fn (array $s): bool => ($s['visibleWhen'] ?? []) !== ['mobile_breakpoint' => -1]);

    expect(array_column($shown, 'key'))->toBe(['mobile_breakpoint', 'tablet_breakpoint', 'analytics_enabled', 'retention_days', 'label_text']);
});

it('has every picture and script the manifest names', function (): void {
    $json = json_encode(manifest(), JSON_UNESCAPED_SLASHES);
    preg_match_all('#"((?:art|dist)/[^"]+)"#', (string) $json, $files);

    expect($files[1])->toHaveCount(7);

    foreach ($files[1] as $file) {
        expect(dirname(__DIR__, 2).'/'.$file)->toBeFile();
    }
});

it('reads an ad of 0.2.0 as the new form stores it', function (): void {
    $ads = OldSlots::ads([
        'ad1_name' => ' Top ', 'ad1_status' => 'active', 'ad1_position' => 'every_paragraphs', 'ad1_paragraph' => 3, 'ad1_repeat_max' => 4,
        'ad1_code' => 'A', 'ad1_code_b' => 'B', 'ad1_mobile_code_b' => 'BM', 'ad1_weight_a' => 3, 'ad1_terms' => 'category:abc, tag:t, other:x', 'ad1_types' => 'Post', 'ad1_devices' => ['mobile'],
        'ad2_status' => 'active', 'ad2_code' => ' ', 'ad3_code' => 'C',
    ]);

    expect(array_keys($ads))->toBe([1, 3])
        ->and($ads[1]['name'])->toBe('Top')->and($ads[1]['live'])->toBeTrue()
        ->and($ads[1]['data'])->toMatchArray(['spot_article' => 'every_p', 'paragraph_step' => 3, 'most' => 4, 'limit' => true, 'types' => ['post'], 'only_categories' => ['abc'], 'only_tags' => ['t'], 'devices' => ['mobile']])
        ->and($ads[1]['data'])->toMatchArray(['code' => 'A', 'own_mobile' => false, 'weight' => 3, 'try_versions' => true, 'others' => [['code' => 'B', 'own_mobile' => true, 'mobile_code' => 'BM', 'weight' => 1]]])
        ->and($ads[3])->toMatchArray(['name' => 'Ad 3', 'live' => false]);
});

it('asks how often to show a version only once other versions are tried', function (): void {
    $fields = array_column(AdForm::sections()[0]['fields'], null, 'key');

    expect($fields['weight']['visibleWhen'])->toBe(['try_versions' => true])->and($fields['others']['visibleWhen'])->toBe(['try_versions' => true])
        ->and($fields['try_versions']['default'])->toBeFalse()->and($fields['code'])->not->toHaveKey('visibleWhen');
});
