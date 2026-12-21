<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\Attribute\Models\AttributeValue;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Source;
use Webkul\Lead\Models\Type;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config([
        'filesystems.disks.public.root' => sys_get_temp_dir().'/sijilna-attr-editor-'.bin2hex(random_bytes(6)),
        'filesystems.disks.public.driver' => 'local',
    ]);

    Storage::forgetDisk('public');
});

afterEach(function () {
    Storage::forgetDisk('public');

    $publicRoot = config('filesystems.disks.public.root');

    if (is_dir($publicRoot)) {
        File::deleteDirectory($publicRoot);
    }
});

function editorRoundTripAttribute(string $code, string $type, array $overrides = []): Attribute
{
    return Attribute::create(array_merge([
        'code' => $code,
        'name' => 'Round Trip '.ucfirst(str_replace('_', ' ', $code)),
        'type' => $type,
        'entity_type' => 'leads',
        'is_required' => 0,
        'is_unique' => 0,
        'quick_add' => 0,
        'is_user_defined' => 1,
    ], $overrides));
}

function editorRoundTripStored(Attribute $attribute, string $entityType, int $entityId): ?AttributeValue
{
    return AttributeValue::query()
        ->where('entity_type', $entityType)
        ->where('entity_id', $entityId)
        ->where('attribute_id', $attribute->id)
        ->first();
}

it('renders and round-trips the lead attribute editors through create and edit', function () {
    $admin = getDefaultAdmin();
    $pipeline = securityTestPipeline();

    $sourceId = Source::query()->value('id') ?: Source::create(['name' => 'Email'])->id;
    $typeId = Type::query()->value('id') ?: Type::create(['name' => 'New Business'])->id;

    $otherUser = User::create([
        'name' => 'Round Trip Owner',
        'email' => 'roundtrip-owner-'.uniqid().'@example.test',
        'password' => bcrypt('password'),
        'role_id' => $admin->role_id,
        'status' => 1,
    ]);

    $text = editorRoundTripAttribute('rt_text', 'text');
    $textarea = editorRoundTripAttribute('rt_textarea', 'textarea');
    $price = editorRoundTripAttribute('rt_price', 'price');
    $boolean = editorRoundTripAttribute('rt_boolean', 'boolean');
    $select = editorRoundTripAttribute('rt_select', 'select');
    $multiselect = editorRoundTripAttribute('rt_multiselect', 'multiselect');
    $checkbox = editorRoundTripAttribute('rt_checkbox', 'checkbox');
    $email = editorRoundTripAttribute('rt_email', 'email');
    $phone = editorRoundTripAttribute('rt_phone', 'phone');
    $address = editorRoundTripAttribute('rt_address', 'address');
    $lookup = editorRoundTripAttribute('rt_lookup', 'lookup', ['lookup_type' => 'users']);
    $datetime = editorRoundTripAttribute('rt_datetime', 'datetime');
    $date = editorRoundTripAttribute('rt_date', 'date');
    $file = editorRoundTripAttribute('rt_file', 'file');
    $image = editorRoundTripAttribute('rt_image', 'image');

    $selectOptionA = AttributeOption::create(['attribute_id' => $select->id, 'name' => 'Select Alpha', 'sort_order' => 1]);
    $selectOptionB = AttributeOption::create(['attribute_id' => $select->id, 'name' => 'Select Beta', 'sort_order' => 2]);
    $multiOptionA = AttributeOption::create(['attribute_id' => $multiselect->id, 'name' => 'Multi Alpha', 'sort_order' => 1]);
    $multiOptionB = AttributeOption::create(['attribute_id' => $multiselect->id, 'name' => 'Multi Beta', 'sort_order' => 2]);
    $checkboxOptionA = AttributeOption::create(['attribute_id' => $checkbox->id, 'name' => 'Check Alpha', 'sort_order' => 1]);
    $checkboxOptionB = AttributeOption::create(['attribute_id' => $checkbox->id, 'name' => 'Check Beta', 'sort_order' => 2]);

    $assertEditorMarkers = function (string $html) {
        expect($html)
            ->toMatch('/<input[^>]*id="rt_text"[^>]*class="[^"]*t-input/s')
            ->toMatch('/<textarea[^>]*id="rt_textarea"[^>]*class="[^"]*t-textarea/s')
            ->toMatch('/<input[^>]*id="rt_price"[^>]*class="[^"]*t-input--number/s')
            ->toMatch('/<input[^>]*id="rt_boolean"[^>]*class="[^"]*t-toggle__input/s')
            ->toMatch('/<select[^>]*id="rt_select"[^>]*class="[^"]*t-select/s')
            ->toMatch('/<v-field[^>]*id="rt_multiselect"[^>]*class="[^"]*t-select--multiple/s')
            ->toMatch('/<input[^>]*class="t-checkbox"[^>]*id="rt_checkbox-\d+/s')
            ->toMatch('/<v-email-component[^>]*rt_email[^>]*>.*?class="t-email-rows"/s')
            ->toMatch('/<v-phone-component[^>]*rt_phone[^>]*>.*?class="t-phone-rows"/s')
            ->toMatch('/<v-address-component[^>]*rt_address[^>]*>.*?class="t-address".*?name="rt_address\[address\]"/s')
            ->toMatch('/<v-lookup-component[^>]*rt_lookup[^>]*>.*?class="t-lookup".*?name="rt_lookup"/s')
            ->toMatch('/<input[^>]*id="rt_date"[^>]*class="[^"]*t-datepicker__input/s')
            ->toMatch('/<input[^>]*id="rt_datetime"[^>]*class="[^"]*t-datepicker__input/s')
            ->toMatch('/<input[^>]*id="rt_file"[^>]*class="[^"]*t-input--file/s')
            ->toMatch('/<input[^>]*id="rt_image"[^>]*class="[^"]*t-input--file/s');
    };

    test()->actingAs($admin, 'user')
        ->get('/admin/leads/create')
        ->assertOk()
        ->tap(fn ($response) => $assertEditorMarkers($response->getContent()));

    $title = 'Round Trip Lead '.uniqid();
    $firstFile = UploadedFile::fake()->create('first-contract.pdf', 12, 'application/pdf');
    $firstImage = UploadedFile::fake()->image('first-avatar.png', 12, 12);

    $createResponse = test()->actingAs($admin, 'user')->post('/admin/leads/create', [
        'title' => $title,
        'lead_source_id' => $sourceId,
        'lead_type_id' => $typeId,
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $pipeline->stages()->value('id'),
        'user_id' => $admin->id,
        'rt_text' => 'First text value',
        'rt_textarea' => 'First textarea value',
        'rt_price' => '125.50',
        'rt_boolean' => '1',
        'rt_select' => (string) $selectOptionB->id,
        'rt_multiselect' => [(string) $multiOptionA->id, (string) $multiOptionB->id],
        'rt_checkbox' => [(string) $checkboxOptionA->id],
        'rt_email' => [['value' => 'lead-first@example.test', 'label' => 'work']],
        'rt_phone' => [['value' => '+15550100001', 'label' => 'work']],
        'rt_address' => [
            'address' => '1 First Street',
            'country' => 'US',
            'state' => 'CA',
            'city' => 'Firstville',
            'postcode' => '90001',
        ],
        'rt_lookup' => (string) $admin->id,
        'rt_datetime' => '2030-01-02 03:04:05',
        'rt_date' => '2030-01-03',
        'rt_file' => $firstFile,
        'rt_image' => $firstImage,
    ]);

    $createResponse->assertStatus(302);
    $createResponse->assertSessionHasNoErrors();

    $lead = Lead::query()->where('title', $title)->firstOrFail();

    $textValue = editorRoundTripStored($text, 'leads', $lead->id);
    $textareaValue = editorRoundTripStored($textarea, 'leads', $lead->id);
    $priceValue = editorRoundTripStored($price, 'leads', $lead->id);
    $booleanValue = editorRoundTripStored($boolean, 'leads', $lead->id);
    $selectValue = editorRoundTripStored($select, 'leads', $lead->id);
    $multiselectValue = editorRoundTripStored($multiselect, 'leads', $lead->id);
    $checkboxValue = editorRoundTripStored($checkbox, 'leads', $lead->id);
    $emailValue = editorRoundTripStored($email, 'leads', $lead->id);
    $phoneValue = editorRoundTripStored($phone, 'leads', $lead->id);
    $addressValue = editorRoundTripStored($address, 'leads', $lead->id);
    $lookupValue = editorRoundTripStored($lookup, 'leads', $lead->id);
    $datetimeValue = editorRoundTripStored($datetime, 'leads', $lead->id);
    $dateValue = editorRoundTripStored($date, 'leads', $lead->id);
    $fileValue = editorRoundTripStored($file, 'leads', $lead->id);
    $imageValue = editorRoundTripStored($image, 'leads', $lead->id);

    expect($textValue?->text_value)->toBe('First text value')
        ->and($textareaValue?->text_value)->toBe('First textarea value')
        ->and((float) $priceValue?->float_value)->toBe(125.5)
        ->and((int) $booleanValue?->boolean_value)->toBe(1)
        ->and((int) $selectValue?->integer_value)->toBe($selectOptionB->id)
        ->and($multiselectValue?->text_value)->toBe($multiOptionA->id.','.$multiOptionB->id)
        ->and($checkboxValue?->text_value)->toBe((string) $checkboxOptionA->id)
        ->and($emailValue?->json_value)->toEqual([['value' => 'lead-first@example.test', 'label' => 'work']])
        ->and($phoneValue?->json_value)->toEqual([['value' => '+15550100001', 'label' => 'work']])
        ->and($addressValue?->json_value)->toEqual([
            'address' => '1 First Street',
            'country' => 'US',
            'state' => 'CA',
            'city' => 'Firstville',
            'postcode' => '90001',
        ])
        ->and((int) $lookupValue?->integer_value)->toBe($admin->id)
        ->and((string) $datetimeValue?->datetime_value)->toStartWith('2030-01-02 03:04:05')
        ->and((string) $dateValue?->date_value)->toStartWith('2030-01-03');

    $firstFilePath = $fileValue?->text_value;
    $firstImagePath = $imageValue?->text_value;

    expect($firstFilePath)->toStartWith('leads/'.$lead->id.'/')
        ->and($firstImagePath)->toStartWith('leads/'.$lead->id.'/')
        ->and(Storage::disk('public')->exists($firstFilePath))->toBeTrue()
        ->and(Storage::disk('public')->exists($firstImagePath))->toBeTrue();

    $editResponse = test()->actingAs($admin, 'user')->get('/admin/leads/edit/'.$lead->id);
    $editResponse->assertOk();
    $editHtml = $editResponse->getContent();

    $assertEditorMarkers($editHtml);

    expect($editHtml)
        ->toContain('First text value')
        ->toContain('First textarea value')
        ->toContain('125.5')
        ->toContain('lead-first@example.test')
        ->toContain('1 First Street')
        ->toContain('t-attribute-file__thumb')
        ->toContain('t-attribute-file__link')
        ->toContain('admin/settings/attributes/download')
        ->toContain(basename($firstFilePath))
        ->toContain($firstImagePath)
        ->toMatch('/value="'.$selectOptionB->id.'"\s+selected/')
        ->toMatch('/value="'.$multiOptionA->id.'"\s+selected/')
        ->toMatch('/value="'.$multiOptionB->id.'"\s+selected/')
        ->toMatch('/id="rt_boolean"[^>]*checked/')
        ->toMatch('/name="rt_lookup"[^>]*value="'.$admin->id.'"/');

    $secondFile = UploadedFile::fake()->create('second-contract.pdf', 12, 'application/pdf');
    $secondImage = UploadedFile::fake()->image('second-avatar.png', 12, 12);

    $updateResponse = test()->actingAs($admin, 'user')->put('/admin/leads/edit/'.$lead->id, [
        'title' => $title,
        'lead_source_id' => $sourceId,
        'lead_type_id' => $typeId,
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $pipeline->stages()->value('id'),
        'user_id' => $admin->id,
        'rt_text' => 'Second text value',
        'rt_textarea' => 'Second textarea value',
        'rt_price' => '250.75',
        'rt_boolean' => '0',
        'rt_select' => (string) $selectOptionA->id,
        'rt_multiselect' => [(string) $multiOptionB->id],
        'rt_checkbox' => [(string) $checkboxOptionB->id, (string) $checkboxOptionA->id],
        'rt_email' => [['value' => 'lead-second@example.test', 'label' => 'home']],
        'rt_phone' => [['value' => '+15550100002', 'label' => 'home']],
        'rt_address' => [
            'address' => '2 Second Street',
            'country' => 'US',
            'state' => 'NY',
            'city' => 'Secondville',
            'postcode' => '10002',
        ],
        'rt_lookup' => (string) $otherUser->id,
        'rt_datetime' => '2031-02-03 04:05:06',
        'rt_date' => '2031-02-04',
        'rt_file' => $secondFile,
        'rt_image' => $secondImage,
    ]);

    $updateResponse->assertStatus(302);
    $updateResponse->assertSessionHasNoErrors();

    $lead->refresh();

    $secondTextValue = editorRoundTripStored($text, 'leads', $lead->id);
    $secondTextareaValue = editorRoundTripStored($textarea, 'leads', $lead->id);
    $secondPriceValue = editorRoundTripStored($price, 'leads', $lead->id);
    $secondBooleanValue = editorRoundTripStored($boolean, 'leads', $lead->id);
    $secondSelectValue = editorRoundTripStored($select, 'leads', $lead->id);
    $secondMultiselectValue = editorRoundTripStored($multiselect, 'leads', $lead->id);
    $secondCheckboxValue = editorRoundTripStored($checkbox, 'leads', $lead->id);
    $secondEmailValue = editorRoundTripStored($email, 'leads', $lead->id);
    $secondPhoneValue = editorRoundTripStored($phone, 'leads', $lead->id);
    $secondAddressValue = editorRoundTripStored($address, 'leads', $lead->id);
    $secondLookupValue = editorRoundTripStored($lookup, 'leads', $lead->id);
    $secondDatetimeValue = editorRoundTripStored($datetime, 'leads', $lead->id);
    $secondDateValue = editorRoundTripStored($date, 'leads', $lead->id);
    $secondFileValue = editorRoundTripStored($file, 'leads', $lead->id);
    $secondImageValue = editorRoundTripStored($image, 'leads', $lead->id);

    expect($secondTextValue?->text_value)->toBe('Second text value')
        ->and($secondTextareaValue?->text_value)->toBe('Second textarea value')
        ->and((float) $secondPriceValue?->float_value)->toBe(250.75)
        ->and((int) $secondBooleanValue?->boolean_value)->toBe(0)
        ->and((int) $secondSelectValue?->integer_value)->toBe($selectOptionA->id)
        ->and($secondMultiselectValue?->text_value)->toBe((string) $multiOptionB->id)
        ->and($secondCheckboxValue?->text_value)->toBe($checkboxOptionB->id.','.$checkboxOptionA->id)
        ->and($secondEmailValue?->json_value)->toEqual([['value' => 'lead-second@example.test', 'label' => 'home']])
        ->and($secondPhoneValue?->json_value)->toEqual([['value' => '+15550100002', 'label' => 'home']])
        ->and($secondAddressValue?->json_value)->toEqual([
            'address' => '2 Second Street',
            'country' => 'US',
            'state' => 'NY',
            'city' => 'Secondville',
            'postcode' => '10002',
        ])
        ->and((int) $secondLookupValue?->integer_value)->toBe($otherUser->id)
        ->and((string) $secondDatetimeValue?->datetime_value)->toStartWith('2031-02-03 04:05:06')
        ->and((string) $secondDateValue?->date_value)->toStartWith('2031-02-04');

    $secondFilePath = $secondFileValue?->text_value;
    $secondImagePath = $secondImageValue?->text_value;

    expect($secondFilePath)->not->toBe($firstFilePath)
        ->and($secondImagePath)->not->toBe($firstImagePath)
        ->and(Storage::disk('public')->exists($secondFilePath))->toBeTrue()
        ->and(Storage::disk('public')->exists($secondImagePath))->toBeTrue()
        ->and(Storage::disk('public')->exists($firstFilePath))->toBeFalse()
        ->and(Storage::disk('public')->exists($firstImagePath))->toBeFalse();
});

it('renders and round-trips the person email, phone and address editors', function () {
    $admin = getDefaultAdmin();

    webFormAttributeFor('persons', 'emails');
    webFormAttributeFor('persons', 'contact_numbers');

    $address = editorRoundTripAttribute('rt_person_address', 'address', [
        'entity_type' => 'persons',
    ]);

    $createPage = test()->actingAs($admin, 'user')->get('/admin/contacts/persons/create');
    $createPage->assertOk();

    expect($createPage->getContent())
        ->toContain('t-email-rows')
        ->toContain('t-phone-rows')
        ->toMatch('/<v-address-component[^>]*rt_person_address[^>]*>.*?class="t-address".*?name="rt_person_address\[address\]"/s');

    $personName = 'Round Trip Person '.uniqid();
    $firstEmail = 'person-first-'.uniqid().'@example.test';
    $secondEmail = 'person-second-'.uniqid().'@example.test';

    $createResponse = test()->actingAs($admin, 'user')->post('/admin/contacts/persons/create', [
        'name' => $personName,
        'emails' => [['value' => $firstEmail, 'label' => 'work']],
        'contact_numbers' => [['value' => '+15550100010', 'label' => 'work']],
        'rt_person_address' => [
            'address' => '3 Person Street',
            'country' => 'EG',
            'state' => 'Cairo',
            'city' => 'Cairo',
            'postcode' => '11511',
        ],
    ]);

    $createResponse->assertStatus(302);
    $createResponse->assertSessionHasNoErrors();

    $person = Person::query()->where('name', $personName)->firstOrFail();

    $firstAddressValue = editorRoundTripStored($address, 'persons', $person->id);

    expect($person->emails)->toEqual([['value' => $firstEmail, 'label' => 'work']])
        ->and($person->contact_numbers)->toEqual([['value' => '+15550100010', 'label' => 'work']])
        ->and($firstAddressValue?->json_value)->toEqual([
            'address' => '3 Person Street',
            'country' => 'EG',
            'state' => 'Cairo',
            'city' => 'Cairo',
            'postcode' => '11511',
        ]);

    $editPage = test()->actingAs($admin, 'user')->get('/admin/contacts/persons/edit/'.$person->id);
    $editPage->assertOk();

    expect($editPage->getContent())
        ->toContain('t-email-rows')
        ->toContain('t-phone-rows')
        ->toContain('3 Person Street')
        ->toContain('t-address');

    $updateResponse = test()->actingAs($admin, 'user')->put('/admin/contacts/persons/edit/'.$person->id, [
        'name' => $personName,
        'emails' => [['value' => $secondEmail, 'label' => 'home']],
        'contact_numbers' => [['value' => '+15550100011', 'label' => 'home']],
        'rt_person_address' => [
            'address' => '4 Person Street',
            'country' => 'EG',
            'state' => 'Giza',
            'city' => 'Giza',
            'postcode' => '12511',
        ],
    ]);

    $updateResponse->assertStatus(302);
    $updateResponse->assertSessionHasNoErrors();

    $person->refresh();
    $secondAddressValue = editorRoundTripStored($address, 'persons', $person->id);

    expect($person->emails)->toEqual([['value' => $secondEmail, 'label' => 'home']])
        ->and($person->contact_numbers)->toEqual([['value' => '+15550100011', 'label' => 'home']])
        ->and($secondAddressValue?->json_value)->toEqual([
            'address' => '4 Person Street',
            'country' => 'EG',
            'state' => 'Giza',
            'city' => 'Giza',
            'postcode' => '12511',
        ]);
});
