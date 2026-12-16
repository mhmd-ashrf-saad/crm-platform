<?php

function deliverability_doc(string $relative): string
{
    $path = base_path($relative);

    expect(file_exists($path))->toBeTrue("{$relative} is missing");

    return (string) file_get_contents($path);
}

function deliverability_resolves(string $fromRelative, string $markdownLinkTarget): bool
{
    $target = strtok($markdownLinkTarget, '#');

    if ($target === '' || str_contains($target, '://') || str_starts_with($target, 'mailto:')) {
        return true;
    }

    $resolved = dirname(base_path($fromRelative)).'/'.$target;

    return file_exists($resolved);
}

it('carries the ordered per-instance deliverability checklist', function () {
    $runbook = deliverability_doc('docs/ops/email-deliverability.md');

    // The order is the procedure: inventory and the provider IP allow-list
    // come before any record is published or any message is sent.
    $positions = [
        'sender inventory' => strpos($runbook, 'Inventory every sender'),
        'ip allow-list first' => strpos($runbook, 'IP allow-list BEFORE the first send'),
        'spf append' => strpos($runbook, 'append, never replace'),
        'dkim one path' => strpos($runbook, 'one signing path only'),
        'dkim custody' => strpos($runbook, 'env or file only, never the database, never git'),
        'dmarc ramp' => strpos($runbook, 'p=none` → `quarantine` → `reject`'),
        'root default' => strpos($runbook, 'Root domain is the default'),
        'warm-up verify-at-execution' => strpos($runbook, 'verify at execution, not a proven schedule'),
        'seed matrix' => strpos($runbook, 'Gmail/Yahoo/Outlook seed matrix'),
        'monitoring cadence' => strpos($runbook, 'Monitoring cadence after go-live'),
    ];

    foreach ($positions as $label => $position) {
        expect($position)->not->toBeFalse("runbook is missing step: {$label}");
    }

    expect($positions['sender inventory'])->toBeLessThan($positions['ip allow-list first'])
        ->and($positions['ip allow-list first'])->toBeLessThan($positions['spf append'])
        ->and($positions['spf append'])->toBeLessThan($positions['seed matrix']);

    // The rungs of the ramp and the review gate between them.
    expect($runbook)->toContain('`p=none`')
        ->and($runbook)->toContain('`p=quarantine`')
        ->and($runbook)->toContain('`p=reject`')
        ->and($runbook)->toContain('rua review gate');

    // Verification is commands plus observed headers, not a provider tick.
    expect($runbook)->toContain('dig +short TXT')
        ->and($runbook)->toContain('dig +short CNAME')
        ->and($runbook)->toContain('Authentication-Results')
        ->and($runbook)->toContain('`spf=pass`')
        ->and($runbook)->toContain('`dkim=pass`')
        ->and($runbook)->toContain('`dmarc=pass`')
        ->and($runbook)->toContain('Outlook');
});

it('reconciles the crm-dto delivery shorthand with the unproven placement record, with dates', function () {
    $runbook = deliverability_doc('docs/ops/email-deliverability.md');
    $deploy = deliverability_doc('deploy/README.md');

    expect($runbook)->toContain('closed 2026-10-23')
        ->and($runbook)->toContain('measured')
        ->and($runbook)->toContain('**no inbox arrival at Gmail, Yahoo or Outlook has been')
        ->and($runbook)->toContain('placement stays unproven until the')
        // The close reason is history and is quoted, not edited away.
        ->and($runbook)->toContain('template arrived');

    expect($deploy)->toContain('records the same day\'s sending-path proof in shorthand')
        ->and($deploy)->toContain('placement stays unproven until someone reads');
});

it('is pointed to, and points back, from the deploy, secrets and decisions documents', function () {
    $runbook = deliverability_doc('docs/ops/email-deliverability.md');
    $deploy = deliverability_doc('deploy/README.md');
    $secrets = deliverability_doc('docs/ops/secrets-handling.md');
    $decisions = deliverability_doc('docs/ops/decisions-to-confirm.md');
    $opsIndex = deliverability_doc('docs/ops/README.md');

    expect($deploy)->toContain('docs/ops/email-deliverability.md')
        ->and($runbook)->toContain('deploy/README.md')
        ->and($runbook)->toContain('secrets-handling.md')
        ->and($opsIndex)->toContain('email-deliverability.md');

    // §1b lists the app-side DKIM key as a conditional secret; §3e owns its custody.
    expect($secrets)->toContain('MAIL_DKIM_KEY')
        ->and($secrets)->toContain('env or file only, never the database')
        ->and($secrets)->toContain('email-deliverability.md');

    // D30 is cited as still open: the runbook executes against a default, it does not decide.
    $d30 = '';
    foreach (explode("\n", $decisions) as $line) {
        if (str_starts_with($line, '| D30 |')) {
            $d30 = $line;
        }
    }

    expect($d30)->not->toBe('')
        ->and($d30)->toContain('email-deliverability.md')
        ->and($d30)->toEndWith('| open |');

    // Every relative markdown link in the runbook resolves inside the tree.
    preg_match_all('/\]\(([^)]+)\)/', $runbook, $links);
    foreach ($links[1] as $link) {
        if (str_starts_with($link, '#')) {
            continue;
        }
        expect(deliverability_resolves('docs/ops/email-deliverability.md', $link))
            ->toBeTrue("unresolved link in runbook: {$link}");
    }
});

it('records no secret value for any instance', function () {
    $runbook = deliverability_doc('docs/ops/email-deliverability.md');

    expect($runbook)->not->toContain('BEGIN PRIVATE KEY')
        ->and($runbook)->not->toContain('xsmtpsib-')
        ->and($runbook)->not->toMatch('/brevo-code:[a-f0-9]{8,}/')
        ->and($runbook)->not->toMatch('/k=rsa;p=[A-Za-z0-9+\/=]{40,}/');
});
