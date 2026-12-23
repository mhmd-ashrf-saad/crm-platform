<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Webkul\Lead\DataPatches\RenameSeededArabicValuesPatch;

uses(DatabaseTransactions::class);

it('renames lead seed rows before the activity log translation migration runs', function () {
    DB::table('core_config')->updateOrInsert(
        ['code' => 'general.general.locale_settings.locale'],
        ['value' => 'ar', 'created_at' => now(), 'updated_at' => now()]
    );

    config(['app.locale' => 'ar']);

    DB::table('attributes')
        ->where('entity_type', 'leads')
        ->where('code', 'lead_pipeline_stage_id')
        ->update(['name' => 'المرحلة']);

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

    $newStageId = (int) DB::table('lead_pipeline_stages')->where('code', 'new')->value('id');
    $prospectStageId = (int) DB::table('lead_pipeline_stages')->where('code', 'prospect')->value('id');

    $activityId = DB::table('activities')->insertGetId([
        'title' => 'Updated Stage',
        'type' => 'system',
        'additional' => json_encode([
            'attribute' => 'Stage',
            'old' => ['label' => 'New', 'value' => $newStageId],
            'new' => ['label' => 'Prospect', 'value' => $prospectStageId],
        ], JSON_UNESCAPED_UNICODE),
        'user_id' => DB::table('users')->value('id'),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('data_patches')->where('patch', RenameSeededArabicValuesPatch::KEY)->delete();

    $renameMigration = require base_path('packages/Webkul/Lead/src/Database/Migrations/2026_11_04_120000_rename_seeded_arabic_values.php');
    $renameMigration->up();

    expect(DB::table('lead_pipeline_stages')->where('code', 'prospect')->value('name'))->toBe('عميل محتمل')
        ->and(DB::table('lead_pipeline_stages')->where('code', 'new')->value('name'))->toBe('جديد')
        ->and(DB::table('data_patches')->where('patch', RenameSeededArabicValuesPatch::KEY)->count())->toBe(1);

    $translateMigration = require base_path('database/migrations/2026_11_05_150000_translate_activity_log_to_arabic.php');
    $translateMigration->up();

    $activity = DB::table('activities')->where('id', $activityId)->first();
    $additional = json_decode((string) $activity->additional, true);

    expect($activity->title)->toBe('تم تحديث المرحلة')
        ->and($additional['old']['label'])->toBe('جديد')
        ->and($additional['new']['label'])->toBe('عميل محتمل');
});

it('backfills unique_id columns idempotently while their unique indexes exist', function () {
    $attributeId = (int) DB::table('attributes')
        ->where('entity_type', 'leads')
        ->where('code', 'title')
        ->value('id');

    DB::table('attribute_values')->insert([
        'entity_type' => 'leads',
        'entity_id' => 987654,
        'attribute_id' => $attributeId,
        'unique_id' => null,
    ]);

    expect(DB::table('attribute_values')->where('entity_id', 987654)->value('unique_id'))->toBeNull();

    $userId = (int) DB::table('users')->value('id');
    $organizationId = DB::table('organizations')->insertGetId([
        'name' => 'Backfill Organization',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $personId = DB::table('persons')->insertGetId([
        'name' => 'Backfill Person',
        'emails' => json_encode([['value' => 'backfill@example.test', 'label' => 'work']]),
        'contact_numbers' => json_encode([['value' => '555-0100', 'label' => 'work']]),
        'organization_id' => $organizationId,
        'user_id' => $userId,
        'unique_id' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $expectedPersonUniqueId = "{$userId}|{$organizationId}|backfill@example.test|555-0100";

    expect(DB::table('attribute_values')->where('entity_id', 987654)->value('unique_id'))->toBeNull()
        ->and(DB::table('persons')->where('id', $personId)->value('unique_id'))->toBeNull();

    expect(Artisan::call('sijilna:data-patches', ['--force' => true]))->toBe(0)
        ->and(DB::table('attribute_values')->where('entity_id', 987654)->value('unique_id'))
        ->toBe('987654|'.$attributeId)
        ->and(DB::table('persons')->where('id', $personId)->value('unique_id'))
        ->toBe($expectedPersonUniqueId);

    expect(Artisan::call('sijilna:data-patches', ['--force' => true]))->toBe(0)
        ->and(DB::table('attribute_values')->where('entity_id', 987654)->value('unique_id'))
        ->toBe('987654|'.$attributeId)
        ->and(DB::table('persons')->where('id', $personId)->value('unique_id'))
        ->toBe($expectedPersonUniqueId);
});
