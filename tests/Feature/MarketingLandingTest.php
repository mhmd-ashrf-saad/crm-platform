<?php

use App\Http\Controllers\MarketingController;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Lead\Models\Lead;

uses(DatabaseTransactions::class);

/**
 * The public marketing pages (crm-az6): the landing page at the product
 * domain root, the offer page, the contact route that turns an enquiry
 * into a lead, and the screenshots of the real interface.
 *
 * The landing page answers at "/" only where SIJILNA_MARKETING_HOME is
 * set, so a client instance keeps redirecting its root to the admin
 * login. These tests switch the flag per test instead of assuming it.
 */
beforeEach(function () {
    config(['sijilna.marketing_home' => true, 'sijilna.demo_url' => '']);
});

it('redirects the root to the admin login where the marketing home is off', function () {
    config(['sijilna.marketing_home' => false]);

    $this->get('/')
        ->assertRedirect(route('admin.session.create'));
});

it('serves the landing page at the root where the marketing home is on', function () {
    $this->get('/')
        ->assertSuccessful()
        ->assertSee('سجلنا')
        ->assertSee('كل فرصة لها سجل')
        ->assertSee(route('marketing.offer'), false)
        ->assertSee(route('marketing.contact'), false);
});

it('credits the upstream project under its MIT licence on the landing page', function () {
    $this->get('/')
        ->assertSuccessful()
        ->assertSee('Krayin CRM')
        ->assertSee('Webkul Software')
        ->assertSee('MIT')
        ->assertSee('https://github.com/krayin/laravel-crm', false);
});

it('shows a screenshot of the real interface for every shipped capture', function () {
    $response = $this->get('/')->assertSuccessful();

    foreach (MarketingController::SCREENSHOTS as $file) {
        $response->assertSee(route('marketing.screenshot', $file), false);
    }
});

it('links to the demo instance only when an operator has configured it', function () {
    $this->get('/')->assertSuccessful()->assertDontSee('النسخة التجريبية</a>');

    config(['sijilna.demo_url' => 'https://demo.example.test']);

    $this->get('/')->assertSuccessful()->assertSee('https://demo.example.test', false);
});

it('serves an allowlisted screenshot and refuses everything else', function () {
    $file = MarketingController::SCREENSHOTS[0];

    $this->get(route('marketing.screenshot', $file))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'image/webp');

    $this->get(route('marketing.screenshot', 'not-a-shot.webp'))
        ->assertNotFound();
});

it('serves the offer page with the decided prices and the honest limits', function () {
    $this->get(route('marketing.offer'))
        ->assertSuccessful()
        ->assertSee('39,000')
        ->assertSee('75,000')
        ->assertSee('150,000')
        ->assertSee('ليس نظاماً محاسبياً')
        ->assertSee(route('marketing.contact'), false);
});

it('shows the contact form to a guest', function () {
    $this->get(route('marketing.contact'))
        ->assertSuccessful()
        ->assertSee('إرسال الرسالة');
});

it('turns a valid contact submission into a lead on the default pipeline', function () {
    $email = 'prospect-'.uniqid().'@example.test';

    $this->post(route('marketing.contact.store'), [
        'name' => 'Prospect Person',
        'email' => $email,
        'phone' => '01000000000',
        'company' => 'Example Co',
        'message' => 'أريد تركيب سجلنا لفريق المبيعات.',
    ])->assertRedirect(route('marketing.contact'))
        ->assertSessionHas('marketing_sent', true);

    $lead = Lead::query()
        ->where('title', 'like', '%Prospect Person%')
        ->latest('id')
        ->first();

    expect($lead)->not->toBeNull()
        ->and($lead->person)->not->toBeNull();

    $emails = $lead->person->emails;

    expect(is_array($emails) ? ($emails[0]['value'] ?? null) : $emails)
        ->toBe($email);
});

it('rejects an invalid contact submission without creating a lead', function () {
    $before = Lead::query()->count();

    $this->post(route('marketing.contact.store'), [
        'name' => '',
        'email' => 'not-an-email',
        'message' => '',
    ])->assertSessionHasErrors(['name', 'email', 'message']);

    expect(Lead::query()->count())->toBe($before);
});

it('silently drops a submission that fills the honeypot field', function () {
    $before = Lead::query()->count();

    $this->post(route('marketing.contact.store'), [
        'name' => 'Bot',
        'email' => 'bot-'.uniqid().'@example.test',
        'message' => 'spam',
        'website' => 'https://spam.example.test',
    ])->assertRedirect(route('marketing.contact'))
        ->assertSessionMissing('marketing_sent');

    expect(Lead::query()->count())->toBe($before);
});
