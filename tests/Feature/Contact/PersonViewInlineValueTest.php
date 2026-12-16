<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Contact\Repositories\PersonRepository;

uses(DatabaseTransactions::class);

/**
 * The `:value` binding of an inline phone/email control arrives at Vue as the
 * text of one HTML attribute. When that attribute was printed without quotes,
 * a value containing a space (every demo phone number, `+20 100 234 5671`)
 * ended the attribute at the first space, so Vue received a truncated
 * expression such as `[{"label":"work","value":"+20` and its runtime compile
 * threw `SyntaxError: Invalid or unexpected token`, leaving the whole person
 * record blank. Parsing the rendered page the way a browser does and reading
 * the attribute back is the assertion that matters: the raw HTML contains the
 * full number either way, stranded across stray attributes.
 */
function personViewInlineBinding(string $html, string $tag): mixed
{
    $document = new DOMDocument;

    libxml_use_internal_errors(true);

    $document->loadHTML($html);

    libxml_clear_errors();

    $element = $document->getElementsByTagName($tag)->item(0);

    expect($element)->not->toBeNull("the {$tag} control did not render on the person view");

    return json_decode($element->getAttribute(':value'), true);
}

function personViewSpacedPerson(): object
{
    return app(PersonRepository::class)->create([
        'name' => 'Spaced Phone Person '.uniqid(),
        'entity_type' => 'persons',
        'emails' => [['value' => uniqid().'@example.com', 'label' => 'work email']],
        'contact_numbers' => [['value' => '+20 100 234 5671', 'label' => 'work']],
        'job_title' => 'Buyer',
        'user_id' => getDefaultAdmin()->id,
    ]);
}

it('renders the person record when a phone number contains spaces', function () {
    $person = personViewSpacedPerson();

    $response = $this->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.contacts.persons.view', $person->id));

    $response->assertOk();

    expect(personViewInlineBinding($response->getContent(), 'v-inline-phone-edit'))
        ->toBe([['label' => 'work', 'value' => '+20 100 234 5671']]);
});

it('keeps an email label containing a space in one piece on the person record', function () {
    $person = personViewSpacedPerson();

    $response = $this->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.contacts.persons.view', $person->id));

    $response->assertOk();

    $emails = personViewInlineBinding($response->getContent(), 'v-inline-email-edit');

    expect($emails[0]['label'])->toBe('work email');
});

it('still renders a person with no contact number', function () {
    $person = app(PersonRepository::class)->create([
        'name' => 'No Phone Person '.uniqid(),
        'entity_type' => 'persons',
        'emails' => [['value' => uniqid().'@example.com', 'label' => 'work']],
        'contact_numbers' => [],
        'user_id' => getDefaultAdmin()->id,
    ]);

    $this->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.contacts.persons.view', $person->id))
        ->assertOk()
        ->assertSee($person->name);
});
