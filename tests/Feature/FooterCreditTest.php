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

/**
 * The credit shipped before 2026-12-20, exactly as the repository stored it after
 * `core()->sanitizeHtml()`: `rel="noreferrer noopener"` and compact inline style.
 */
function footerCreditStoredLinked(string $wording): string
{
    $sanitizer = new class
    {
        use Sanitizer;
    };

    return $sanitizer->sanitizeHtml(
        $wording.' <span style="color: rgb(11, 60, 93);"><a href="https://sijilna.com" target="_blank">Sijilna</a></span>.'
    );
}

it('ships a plain footer credit with no website hyperlink', function () {
    expect(Brand::FOOTER_CREDIT)
        ->toBe('مدعوم من Sijilna.')
        ->not->toContain('<a')
        ->not->toContain('sijilna.com');

    expect(config('settings.footer.label'))
        ->not->toContain('<a')
        ->not->toContain('sijilna.com');

    $default = core()->getConfigField(footerCreditKey())['default'] ?? null;

    expect($default)
        ->toBe('Powered by Sijilna.')
        ->not->toContain('<a')
        ->not->toContain('sijilna.com');
});

it('rewrites a stored shipped footer credit to plain text and leaves custom rows alone', function () {
    $migration = footerCreditMigration();

    $storedAr = footerCreditStoredLinked('مدعوم من');
    $storedEn = footerCreditStoredLinked('Powered by');

    // Measured live form, so the exact bytes the repository stored are pinned.
    expect($storedAr)->toBe('مدعوم من <span style="color:rgb(11,60,93);"><a href="https://sijilna.com" target="_blank" rel="noreferrer noopener">Sijilna</a></span>.')
        ->and($storedEn)->toBe('Powered by <span style="color:rgb(11,60,93);"><a href="https://sijilna.com" target="_blank" rel="noreferrer noopener">Sijilna</a></span>.');

    footerCreditStored($storedAr);
    $migration->up();
    expect(footerCreditRow())->toBe('مدعوم من Sijilna.');

    // A second run is a no-op.
    $migration->up();
    expect(footerCreditRow())->toBe('مدعوم من Sijilna.');

    footerCreditStored($storedEn);
    $migration->up();
    expect(footerCreditRow())->toBe('Powered by Sijilna.');

    // Down restores the shipped linked forms for the plain wording, and is clean in both directions.
    $migration->down();
    expect(footerCreditRow())->toBe($storedEn);

    footerCreditStored('مدعوم من Sijilna.');
    $migration->down();
    expect(footerCreditRow())->toBe($storedAr);

    $migration->up();
    expect(footerCreditRow())->toBe('مدعوم من Sijilna.');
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
