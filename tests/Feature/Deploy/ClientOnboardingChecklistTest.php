<?php

// The go-live checklist must cover every item a handover can discover missing, and the
// simulated run must disposition every one of them — an item dropped from either document
// would otherwise fail silently until a real client handover.

function expect_onboarding_to_contain(string $document, array $needles, string $label): void
{
    foreach ($needles as $needle) {
        expect($document)->toContain($needle);
    }
}

function onboarding_items(): array
{
    return [
        'Domain and DNS',
        'TLS',
        'Hosting and provisioning',
        'Branding',
        'Administrator account and password policy',
        'Users and roles',
        'Mail configuration',
        'Backup schedule',
        'Data import',
        'Training session',
        'Support channel',
        'Statement of what was promised',
    ];
}

test('the onboarding checklist covers every go-live item with its evidence and pack rules', function () {
    $checklist = (string) file_get_contents(base_path('docs/ops/client-onboarding.md'));

    expect_onboarding_to_contain($checklist, onboarding_items(), 'client-onboarding.md');
    expect_onboarding_to_contain($checklist, [
        'No secret enters the pack',
        'handover pack',
        'deploy/provision-instance.sh',
        'scripts/create-admin.php',
        'incident-response.md',
        'support-sla.md',
    ], 'client-onboarding.md');
});

test('the simulated handover pack dispositions every checklist item and labels itself simulated', function () {
    $pack = (string) file_get_contents(base_path('docs/ops/handover-packs/simulated-acme-trading.md'));

    expect($pack)->toContain('SIMULATED');
    expect_onboarding_to_contain($pack, onboarding_items(), 'simulated-acme-trading.md');
    expect_onboarding_to_contain($pack, [
        'Pack contents',
        'Statement of what was promised (simulated)',
        'handed over out of band',
    ], 'simulated-acme-trading.md');
});

test('neither onboarding document carries a credential value', function () {
    foreach (['docs/ops/client-onboarding.md', 'docs/ops/handover-packs/simulated-acme-trading.md'] as $relative) {
        $document = (string) file_get_contents(base_path($relative));

        expect(preg_match('/^(APP_KEY|DB_PASSWORD|DB_ROOT_PASSWORD|MAIL_PASSWORD|SIJILNA_ADMIN_PASSWORD)=.+$/m', $document))
            ->toBe(0, "{$relative} carries a credential assignment");
    }
});

test('the ops index registers the checklist and the simulated pack', function () {
    $index = (string) file_get_contents(base_path('docs/ops/README.md'));

    expect($index)->toContain('client-onboarding.md')
        ->and($index)->toContain('handover-packs/simulated-acme-trading.md');
});
