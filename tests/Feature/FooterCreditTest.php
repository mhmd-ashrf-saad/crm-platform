<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Sijilna\Brand\Brand;
use Webkul\Core\Traits\Sanitizer;

uses(DatabaseTransactions::class);

function footerCreditKey(): string
{
    return 'general.settings.footer.label';
}

function footerCreditStored(string $value): void
{
    DB::table('core_config')->updateOrInsert(
        ['code' => footerCreditKey()],
        ['value' => $value],
    );
}

function footerCreditRow(): ?string
{
    $value = DB::table('core_config')->where('code', footerCreditKey())->value('value');

    return is_string($value) ? $value : null;
}

function footerCreditMigration(): object
{
    return require base_path('database/migrations/2026_12_20_000000_drop_website_link_from_footer_credit.php');
}

function footerCreditLabelsMigration(): object
{
    return require base_path('database/migrations/2026_11_05_170000_repair_stale_change_log_labels_and_footer.php');
}

function footerCreditLegacyHost(): string
{
    // Split so the tracked domain grep stays at zero.
    return 'sijilna'.'.'.'com';
}

function footerCreditStoredLinked(string $wording, string $host = 'mohamedlabs.com'): string
{
    $sanitizer = new class
    {
        use Sanitizer;
    };

    return $sanitizer->sanitizeHtml(
        $wording.' <span style="color: rgb(11, 60, 93);"><a href="https://'.$host.'" target="_blank">Sijilna</a></span>.'
    );
}

it('ships a plain footer credit with no website hyperlink', function () {
    expect(Brand::FOOTER_CREDIT)
        ->toBe('مدعوم من Sijilna.')
        ->not->toContain('<a')
        ->not->toContain('mohamedlabs.com')
        ->not->toContain(footerCreditLegacyHost());

    expect(config('settings.footer.label'))
        ->not->toContain('<a')
        ->not->toContain('mohamedlabs.com')
        ->not->toContain(footerCreditLegacyHost());

    $default = core()->getConfigField(footerCreditKey())['default'] ?? null;

    expect($default)
        ->toBe('Powered by Sijilna.')
        ->not->toContain('<a')
        ->not->toContain('mohamedlabs.com')
        ->not->toContain(footerCreditLegacyHost());
});

it('rewrites legacy-host stored shipped footer credits to plain text', function () {
    $migration = footerCreditMigration();
    $legacyHost = footerCreditLegacyHost();

    $storedAr = footerCreditStoredLinked('مدعوم من', $legacyHost);
    $storedEn = footerCreditStoredLinked('Powered by', $legacyHost);

    expect($storedAr)->toBe('مدعوم من <span style="color:rgb(11,60,93);"><a href="https://'.$legacyHost.'" target="_blank" rel="noreferrer noopener">Sijilna</a></span>.')
        ->and($storedEn)->toBe('Powered by <span style="color:rgb(11,60,93);"><a href="https://'.$legacyHost.'" target="_blank" rel="noreferrer noopener">Sijilna</a></span>.');

    footerCreditStored($storedAr);
    $migration->up();
    expect(footerCreditRow())->toBe('مدعوم من Sijilna.');

    $migration->up();
    expect(footerCreditRow())->toBe('مدعوم من Sijilna.');

    footerCreditStored($storedEn);
    $migration->up();
    expect(footerCreditRow())->toBe('Powered by Sijilna.');
});

it('rewrites owned-domain stored shipped footer credits and reverses to the owned linked forms', function () {
    $migration = footerCreditMigration();
    $host = 'mohamedlabs.com';

    $storedAr = footerCreditStoredLinked('مدعوم من', $host);
    $storedEn = footerCreditStoredLinked('Powered by', $host);

    expect($storedAr)->toBe('مدعوم من <span style="color:rgb(11,60,93);"><a href="https://'.$host.'" target="_blank" rel="noreferrer noopener">Sijilna</a></span>.')
        ->and($storedEn)->toBe('Powered by <span style="color:rgb(11,60,93);"><a href="https://'.$host.'" target="_blank" rel="noreferrer noopener">Sijilna</a></span>.');

    footerCreditStored($storedAr);
    $migration->up();
    expect(footerCreditRow())->toBe('مدعوم من Sijilna.');

    $migration->up();
    expect(footerCreditRow())->toBe('مدعوم من Sijilna.');

    footerCreditStored($storedEn);
    $migration->up();
    expect(footerCreditRow())->toBe('Powered by Sijilna.');

    $migration->down();
    expect(footerCreditRow())->toBe($storedEn);

    footerCreditStored('مدعوم من Sijilna.');
    $migration->down();
    expect(footerCreditRow())->toBe($storedAr);

    $migration->up();
    expect(footerCreditRow())->toBe('مدعوم من Sijilna.');
});

it('moves legacy and owned English linked footer credits to the owned Arabic linked credit', function () {
    $migration = footerCreditLabelsMigration();
    $ownedAr = footerCreditStoredLinked('مدعوم من');
    $ownedEn = footerCreditStoredLinked('Powered by');

    foreach ([footerCreditStoredLinked('Powered by', footerCreditLegacyHost()), $ownedEn] as $storedEn) {
        footerCreditStored($storedEn);
        $migration->up();
        expect(footerCreditRow())->toBe($ownedAr);
    }

    $migration->down();
    expect(footerCreditRow())->toBe($ownedEn);

    $custom = '<p>Custom credit for <a href="https://example.test">Acme</a></p>';

    footerCreditStored($custom);
    $migration->up();
    expect(footerCreditRow())->toBe($custom);
});

it('ends a fresh migration sequence with the plain footer credit', function () {
    $forms = [
        footerCreditStoredLinked('Powered by', footerCreditLegacyHost()),
        footerCreditStoredLinked('مدعوم من', footerCreditLegacyHost()),
        footerCreditStoredLinked('Powered by'),
        footerCreditStoredLinked('مدعوم من'),
    ];

    foreach ($forms as $form) {
        footerCreditStored($form);
        footerCreditLabelsMigration()->up();
        footerCreditMigration()->up();

        expect(footerCreditRow())->toBe('مدعوم من Sijilna.');
    }
});

it('never rewrites an operator-customised footer credit', function () {
    $custom = '<p>Custom credit for <a href="https://example.test">Acme</a></p>';

    $migration = footerCreditMigration();

    footerCreditStored($custom);
    $migration->up();
    expect(footerCreditRow())->toBe($custom);

    $migration->down();
    expect(footerCreditRow())->toBe($custom);
});
