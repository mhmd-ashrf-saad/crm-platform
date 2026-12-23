<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Webkul\Contact\Models\Person;
use Webkul\GoogleContact\Models\ContactExportBatch;
use Webkul\GoogleContact\Models\GoogleContactAccount;

uses(DatabaseTransactions::class);

it('queues a Google Contacts export as a database job', function () {
    config(['queue.default' => 'database']);

    $admin = getDefaultAdmin();

    GoogleContactAccount::create([
        'user_id' => $admin->id,
        'google_email' => 'google-export-queue@example.test',
        'access_token' => 'test-access-token',
        'refresh_token' => 'test-refresh-token',
        'expires_at' => now()->addHour(),
        'scopes' => ['https://www.googleapis.com/auth/contacts'],
    ]);

    Person::create([
        'name' => 'Google Export Queue Person',
        'emails' => [['label' => 'work', 'value' => 'google-export-'.uniqid().'@example.test']],
        'contact_numbers' => [['label' => 'work', 'value' => '5550199']],
        'user_id' => $admin->id,
    ]);

    $jobsBefore = DB::table('jobs')->count();

    $response = test()
        ->actingAs($admin, 'user')
        ->postJson(route('admin.contacts.persons.google_export.store'), []);

    $response->assertOk()
        ->assertJsonStructure(['message', 'batch_id']);

    expect(DB::table('jobs')->count())->toBe($jobsBefore + 1)
        ->and(ContactExportBatch::find($response->json('batch_id'))->state)->toBe('pending')
        ->and((string) DB::table('jobs')->value('payload'))->toContain('PrepareExportBatch');
});
