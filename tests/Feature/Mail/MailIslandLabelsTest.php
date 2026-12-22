<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

function mailIslandConfig(string $html, string $island): array
{
    $pattern = '/<script type="application\/json" data-island-config="'.preg_quote($island, '/').'">(.*?)<\/script>/s';

    expect(preg_match($pattern, $html, $matches))->toBe(1, "missing island config for {$island}");

    return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
}

it('labels the mail list island with the folder title and keeps the composer title separate', function () {
    $response = test()->actingAs(getDefaultAdmin(), 'user')->get(route('admin.mail.index', ['route' => 'inbox']));

    $response->assertOk();

    $labels = mailIslandConfig($response->getContent(), 'mail-inbox')['labels'];

    expect($labels['title'])
        ->toBe(trans('admin::app.mail.index.inbox'))
        ->not->toBe(trans('admin::app.mail.index.mail.title'))
        ->and($labels['composeTitle'])->toBe(trans('admin::app.mail.index.compose-title'));
});
