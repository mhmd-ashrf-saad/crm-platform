<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Lead\Models\Lead;
use Webkul\WebForm\Models\WebForm;
use Webkul\WebForm\Models\WebFormAttribute;

uses(DatabaseTransactions::class);

function makeThrottleWebForm(): WebForm
{
    securityTestPipeline();

    $webForm = WebForm::create([
        'form_id' => bin2hex(random_bytes(8)),
        'title' => 'Contact us',
        'description' => 'Tell us about your project.',
        'submit_button_label' => 'Send',
        'submit_success_action' => 'message',
        'submit_success_content' => 'Thanks.',
        'create_lead' => 1,
    ]);

    foreach (['leads.title', 'persons.name', 'persons.emails'] as $sortOrder => $qualified) {
        [$entityType, $code] = explode('.', $qualified, 2);

        WebFormAttribute::create([
            'name' => $code,
            'is_required' => 0,
            'is_hidden' => 0,
            'sort_order' => $sortOrder + 1,
            'attribute_id' => webFormAttributeFor($entityType, $code)->id,
            'web_form_id' => $webForm->id,
        ]);
    }

    return $webForm;
}

it('throttles the 11th submission in a minute from the same ip and form', function () {
    $webForm = makeThrottleWebForm();

    $ip = '203.0.113.'.random_int(2, 254);

    $responses = [];

    for ($i = 1; $i <= 11; $i++) {
        $responses[] = test()
            ->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/web-forms/forms/'.$webForm->id, [
                'leads' => ['title' => 'Throttle enquiry '.$i.'-'.bin2hex(random_bytes(3))],
                'persons' => [
                    'name' => 'Visitor',
                    'emails' => [['value' => 'visitor-'.bin2hex(random_bytes(5)).'@example.invalid', 'label' => 'work']],
                ],
            ]);
    }

    foreach (array_slice($responses, 0, 10) as $response) {
        $response->assertStatus(200);
    }

    $responses[10]->assertStatus(429);
});

it('does not count a throttled speaker against a different form', function () {
    $webForm = makeThrottleWebForm();

    $otherForm = makeThrottleWebForm();

    $ip = '198.51.100.'.random_int(2, 254);

    for ($i = 1; $i <= 10; $i++) {
        test()
            ->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/web-forms/forms/'.$webForm->id, [
                'leads' => ['title' => 'Throttle enquiry '.$i.'-'.bin2hex(random_bytes(3))],
                'persons' => [
                    'name' => 'Visitor',
                    'emails' => [['value' => 'visitor-'.bin2hex(random_bytes(5)).'@example.invalid', 'label' => 'work']],
                ],
            ])
            ->assertStatus(200);
    }

    test()
        ->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post('/web-forms/forms/'.$otherForm->id, [
            'leads' => ['title' => 'Other form enquiry'],
            'persons' => [
                'name' => 'Visitor',
                'emails' => [['value' => 'visitor-'.bin2hex(random_bytes(5)).'@example.invalid', 'label' => 'work']],
            ],
        ])
        ->assertStatus(200);

    expect(Lead::where('title', 'Other form enquiry')->exists())->toBeTrue();
});
