<?php

use Illuminate\Support\Facades\Mail;
use Webkul\Admin\Notifications\Common;
use Webkul\Admin\Notifications\User\UserResetPassword;
use Webkul\EmailTemplate\Models\EmailTemplate;
use Webkul\Marketing\Mail\CampaignMail;
use Webkul\Marketing\Models\Campaign;
use Webkul\User\Models\User;

function messageIdCapturedIds(): array
{
    $transport = Mail::mailer()->getSymfonyTransport();

    while (str_starts_with($transport::class, 'App\\Support\\Mail\\')) {
        $property = new ReflectionProperty($transport, 'transport');
        $property->setAccessible(true);
        $transport = $property->getValue($transport);
    }

    return collect($transport->messages())->map(fn ($sent) => $sent->getMessageId())->all();
}

beforeEach(function () {
    config([
        'mail.default' => 'array',
        'mail.from.address' => 'probe@acme.test',
        'mail.from.name' => 'Probe',
        'mail.domain' => 'webkul.com',
    ]);

    Mail::purge('array');
});

it('stamps the from domain on a raw Symfony message-id', function () {
    Mail::raw('hi', fn ($message) => $message->to('dest@dest.test')->subject('probe'));

    expect(messageIdCapturedIds())->toHaveCount(1)
        ->and(messageIdCapturedIds()[0])->toEndWith('@acme.test');
});

it('stamps the from domain on the Common notification message-id', function () {
    Mail::send(new Common(['to' => ['dest@dest.test'], 'subject' => 's', 'body' => 'b']));

    expect(messageIdCapturedIds())->toHaveCount(1)
        ->and(messageIdCapturedIds()[0])->toEndWith('@acme.test');
});

it('stamps the from domain on the campaign message-id', function () {
    $campaign = new Campaign;
    $campaign->subject = 'Camp';

    $template = new EmailTemplate;
    $template->content = '<p>hi</p>';
    $campaign->setRelation('email_template', $template);

    Mail::send(new CampaignMail('dest@dest.test', $campaign));

    expect(messageIdCapturedIds())->toHaveCount(1)
        ->and(messageIdCapturedIds()[0])->toEndWith('@acme.test');
});

it('stamps the from domain on the password reset message-id', function () {
    $user = new User;
    $user->name = 'Probe User';
    $user->email = 'dest@dest.test';

    $user->notify(new UserResetPassword('token'));

    expect(messageIdCapturedIds())->toHaveCount(1)
        ->and(messageIdCapturedIds()[0])->toEndWith('@acme.test');
});
