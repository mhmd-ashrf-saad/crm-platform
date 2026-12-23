<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Webkul\Core\DataPatch\DataPatchRunner;
use Webkul\Lead\DataPatches\RenameSeededArabicValuesPatch;

uses(DatabaseTransactions::class);

function renameSeededLocaleSetting(): string
{
    return 'general.general.locale_settings.locale';
}

function renameSeededSetLocale(?string $storedLocale, string $appLocale = 'en'): void
{
    DB::table('core_config')->where('code', renameSeededLocaleSetting())->delete();

    if ($storedLocale !== null) {
        DB::table('core_config')->insert([
            'code' => renameSeededLocaleSetting(),
            'value' => $storedLocale,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    config(['app.locale' => $appLocale]);
}

function renameSeededCountRows(): array
{
    return [
        'lead_pipeline_stages' => DB::table('lead_pipeline_stages')->count(),
        'lead_sources' => DB::table('lead_sources')->count(),
        'lead_types' => DB::table('lead_types')->count(),
        'lead_pipelines' => DB::table('lead_pipelines')->count(),
    ];
}

function renameSeededWriteEnglishRows(): void
{
    $stages = [
        'new' => 'New',
        'follow-up' => 'Follow Up',
        'prospect' => 'Prospect',
        'negotiation' => 'Negotiation',
        'won' => 'Won',
        'lost' => 'Lost',
    ];

    foreach ($stages as $code => $name) {
        DB::table('lead_pipeline_stages')->where('code', $code)->update(['name' => $name]);
    }

    foreach ([1 => 'Email', 2 => 'Web', 3 => 'Web Form', 4 => 'Phone', 5 => 'Direct'] as $id => $name) {
        DB::table('lead_sources')->where('id', $id)->update(['name' => $name]);
    }

    foreach ([1 => 'New Business', 2 => 'Existing Business'] as $id => $name) {
        DB::table('lead_types')->where('id', $id)->update(['name' => $name]);
    }

    DB::table('lead_pipelines')->where('id', 1)->update(['name' => 'Default Pipeline']);
}

it('renames legacy English seed rows on an existing install and is idempotent', function () {
    renameSeededSetLocale('ar', 'ar');
    renameSeededWriteEnglishRows();

    DB::table('lead_pipeline_stages')->where('code', 'new')->update(['name' => 'Client Stage']);
    DB::table('lead_sources')->where('id', 5)->update(['name' => 'Client Direct']);

    $patch = app(RenameSeededArabicValuesPatch::class);
    app(DataPatchRunner::class)->apply($patch);

    $expectedStages = [
        'new' => 'جديد',
        'follow-up' => 'متابعة',
        'prospect' => 'عميل محتمل',
        'negotiation' => 'مفاوضات',
        'won' => 'مكتسب',
        'lost' => 'مفقود',
    ];

    expect(DB::table('lead_pipeline_stages')->pluck('name', 'code')->all())->toMatchArray($expectedStages)
        ->and(DB::table('lead_sources')->pluck('name', 'id')->all())->toMatchArray([
            1 => 'البريد الإلكتروني',
            2 => 'ويب',
            3 => 'نموذج ويب',
            4 => 'الهاتف',
            5 => 'Client Direct',
        ])
        ->and(DB::table('lead_types')->pluck('name', 'id')->all())->toMatchArray([
            1 => 'عمل جديد',
            2 => 'عمل قائم',
        ])
        ->and(DB::table('lead_pipelines')->where('id', 1)->value('name'))->toBe('مسار المبيعات الافتراضي');

    $snapshot = [
        DB::table('lead_pipeline_stages')->pluck('name', 'id')->all(),
        DB::table('lead_sources')->pluck('name', 'id')->all(),
        DB::table('lead_types')->pluck('name', 'id')->all(),
        DB::table('lead_pipelines')->pluck('name', 'id')->all(),
    ];

    app(DataPatchRunner::class)->apply($patch);

    expect([
        DB::table('lead_pipeline_stages')->pluck('name', 'id')->all(),
        DB::table('lead_sources')->pluck('name', 'id')->all(),
        DB::table('lead_types')->pluck('name', 'id')->all(),
        DB::table('lead_pipelines')->pluck('name', 'id')->all(),
    ])->toBe($snapshot);
});

it('renames seeded English lead rows on an English install and keeps a forced rerun idempotent', function () {
    renameSeededSetLocale('en', 'en');
    renameSeededWriteEnglishRows();

    $counts = renameSeededCountRows();

    expect(Artisan::call('sijilna:data-patches', ['--force' => true]))->toBe(0);

    expect(DB::table('lead_pipeline_stages')->pluck('name', 'code')->all())->toMatchArray([
        'new' => 'جديد',
        'follow-up' => 'متابعة',
        'prospect' => 'عميل محتمل',
        'negotiation' => 'مفاوضات',
        'won' => 'مكتسب',
        'lost' => 'مفقود',
    ])
        ->and(DB::table('lead_sources')->pluck('name', 'id')->all())->toMatchArray([
            1 => 'البريد الإلكتروني',
            2 => 'ويب',
            3 => 'نموذج ويب',
            4 => 'الهاتف',
            5 => 'مباشر',
        ])
        ->and(DB::table('lead_types')->pluck('name', 'id')->all())->toMatchArray([
            1 => 'عمل جديد',
            2 => 'عمل قائم',
        ])
        ->and(DB::table('lead_pipelines')->where('id', 1)->value('name'))->toBe('مسار المبيعات الافتراضي')
        ->and(renameSeededCountRows())->toBe($counts);

    $snapshot = [
        DB::table('lead_pipeline_stages')->pluck('name', 'id')->all(),
        DB::table('lead_sources')->pluck('name', 'id')->all(),
        DB::table('lead_types')->pluck('name', 'id')->all(),
        DB::table('lead_pipelines')->pluck('name', 'id')->all(),
    ];

    expect(Artisan::call('sijilna:data-patches', ['--force' => true]))->toBe(0)
        ->and(renameSeededCountRows())->toBe($counts)
        ->and([
            DB::table('lead_pipeline_stages')->pluck('name', 'id')->all(),
            DB::table('lead_sources')->pluck('name', 'id')->all(),
            DB::table('lead_types')->pluck('name', 'id')->all(),
            DB::table('lead_pipelines')->pluck('name', 'id')->all(),
        ])->toBe($snapshot);
});

it('does not duplicate an existing Arabic row or rename a client-edited value', function () {
    renameSeededWriteEnglishRows();

    DB::table('lead_sources')->where('id', 2)->update(['name' => 'ويب']);
    DB::table('lead_sources')->where('id', 5)->update(['name' => 'Client Direct']);

    $stagesBefore = DB::table('lead_pipeline_stages')->count();
    $sourcesBefore = DB::table('lead_sources')->count();

    $patch = app(RenameSeededArabicValuesPatch::class);
    $patch->apply();
    $patch->apply();

    expect(DB::table('lead_pipeline_stages')->count())->toBe($stagesBefore)
        ->and(DB::table('lead_sources')->count())->toBe($sourcesBefore)
        ->and(DB::table('lead_sources')->where('name', 'ويب')->count())->toBe(1)
        ->and(DB::table('lead_sources')->where('id', 5)->value('name'))->toBe('Client Direct')
        ->and(DB::table('lead_sources')->where('id', 1)->value('name'))->toBe('البريد الإلكتروني');
});
