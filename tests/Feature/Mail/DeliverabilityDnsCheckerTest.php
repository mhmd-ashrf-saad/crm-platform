<?php

use Symfony\Component\Process\Process;

/**
 * Behaviour of scripts/check-deliverability-dns.sh against a stub dig.
 *
 * The stub answers from fixture files named by the md5 of "TYPE name", so
 * each case publishes exactly the DNS it means to. No network is touched:
 * the checker is exercised through its DIG_BIN seam, which is also how an
 * operator can replay a captured zone offline.
 */
function deliverabilityDnsFixtureDir(array $records): string
{
    $dir = sys_get_temp_dir().'/deliverability-dns-'.uniqid('', true);
    mkdir($dir, 0777, true);

    foreach ($records as $key => $output) {
        [$type, $name] = explode(' ', $key, 2);
        file_put_contents($dir.'/'.md5("{$type} {$name}"), $output);
    }

    $stub = "#!/usr/bin/env bash\n"
        ."TYPE=\"\"; NAME=\"\"\n"
        ."for arg in \"\$@\"; do\n"
        ."  case \"\$arg\" in\n"
        ."    TXT|CNAME|MX) TYPE=\"\$arg\" ;;\n"
        ."    +*) ;;\n"
        ."    *) NAME=\"\$arg\" ;;\n"
        ."  esac\n"
        ."done\n"
        ."FILE=\"\${DIG_FIXTURE_DIR:?}/\$(printf '%s %s' \"\$TYPE\" \"\$NAME\" | md5sum | cut -d' ' -f1)\"\n"
        ."[ -f \"\$FILE\" ] && cat \"\$FILE\"\n"
        ."exit 0\n";

    file_put_contents($dir.'/dig', $stub);
    chmod($dir.'/dig', 0755);

    return $dir;
}

/**
 * @return array{0: int, 1: string} exit code and combined output
 */
function runDeliverabilityDnsChecker(string $fixtureDir, array $args): array
{
    $env = [
        'DIG_BIN' => $fixtureDir.'/dig',
        'DIG_FIXTURE_DIR' => $fixtureDir,
        'PATH' => getenv('PATH'),
    ];

    // The repository root, not base_path(): this suite exercises a shell
    // script through its DIG_BIN seam and must not depend on the Laravel
    // application having booted (or on which checkout vendor/ came from).
    $root = dirname(__DIR__, 3);

    $process = new Process(
        array_merge(['bash', $root.'/scripts/check-deliverability-dns.sh'], $args),
        $root,
        $env,
    );
    $process->setTimeout(20);
    $process->run();

    return [$process->getExitCode() ?? 1, $process->getOutput().$process->getErrorOutput()];
}

function deliverabilityDnsVendorRecords(array $overrides = []): array
{
    $key = str_repeat('A', 64);

    return array_merge([
        'TXT client.example' => "\"brevo-code:0123456789abcdef0123456789abcdef\"\n"
            ."\"v=spf1 include:_spf.mx.cloudflare.net include:spf.brevo.com ~all\"\n",
        'TXT _dmarc.client.example' => "\"v=DMARC1; p=none; rua=mailto:rua@dmarc.example.net\"\n",
        'CNAME brevo1._domainkey.client.example' => "b1.client-example.dkim.example.net.\n",
        'TXT b1.client-example.dkim.example.net' => "\"v=DKIM1; k=rsa; \" \"p={$key}\"\n",
        'CNAME brevo2._domainkey.client.example' => "b2.client-example.dkim.example.net.\n",
        'TXT b2.client-example.dkim.example.net' => "\"v=DKIM1; k=rsa; \" \"p={$key}\"\n",
        'MX client.example' => "10 route1.mx.example.net.\n",
    ], $overrides);
}

it('passes a vendor-shaped record set and prints no ownership or key values', function () {
    $dir = deliverabilityDnsFixtureDir(deliverabilityDnsVendorRecords());

    [$exit, $output] = runDeliverabilityDnsChecker($dir, [
        'client.example',
        '--expect-spf-include', 'include:_spf.mx.cloudflare.net',
        '--expect-spf-include', 'include:spf.brevo.com',
        '--dkim-selector', 'brevo1',
        '--dkim-selector', 'brevo2',
        '--expect-dmarc-policy', 'none',
    ]);

    expect($exit)->toBe(0)
        ->and($output)->toContain('RESULT: PASS')
        ->and($output)->toContain('SPF: exactly one v=spf1 record')
        ->and($output)->toContain('DMARC: p=none matches the expected stage')
        ->and($output)->toContain('DKIM brevo1')
        ->and($output)->toContain('DKIM brevo2')
        // The ownership TXT and the DKIM public key are public DNS, but the
        // runbook forbids pasting the first into records and the checker
        // characterises rather than echoes the second.
        ->and($output)->not->toContain('brevo-code')
        ->and($output)->not->toContain(str_repeat('A', 64));
});

it('fails when a second SPF record exists or an expected include is missing', function () {
    $dir = deliverabilityDnsFixtureDir(deliverabilityDnsVendorRecords([
        'TXT client.example' => "\"v=spf1 include:spf.brevo.com ~all\"\n"
            ."\"v=spf1 include:_spf.mx.cloudflare.net ~all\"\n",
    ]));

    [$exit, $output] = runDeliverabilityDnsChecker($dir, ['client.example']);

    expect($exit)->toBe(1)
        ->and($output)->toContain('FAIL SPF: expected exactly one v=spf1 record, found 2')
        ->and($output)->toContain('RESULT: FAIL');

    $dir = deliverabilityDnsFixtureDir(deliverabilityDnsVendorRecords([
        'TXT client.example' => "\"v=spf1 include:_spf.mx.cloudflare.net ~all\"\n",
    ]));

    [$exit, $output] = runDeliverabilityDnsChecker($dir, [
        'client.example',
        '--expect-spf-include', 'include:spf.brevo.com',
    ]);

    expect($exit)->toBe(1)
        ->and($output)->toContain('FAIL SPF: expected mechanism missing: include:spf.brevo.com');
});

it('fails a DMARC stage mismatch and a revoked DKIM key', function () {
    $dir = deliverabilityDnsFixtureDir(deliverabilityDnsVendorRecords());

    [$exit, $output] = runDeliverabilityDnsChecker($dir, [
        'client.example',
        '--expect-dmarc-policy', 'quarantine',
    ]);

    expect($exit)->toBe(1)
        ->and($output)->toContain('FAIL DMARC: p=none does not match expected p=quarantine');

    $dir = deliverabilityDnsFixtureDir(deliverabilityDnsVendorRecords([
        'TXT b1.client-example.dkim.example.net' => "\"v=DKIM1; k=rsa; p=\"\n",
    ]));

    [$exit, $output] = runDeliverabilityDnsChecker($dir, [
        'client.example',
        '--dkim-selector', 'brevo1',
    ]);

    expect($exit)->toBe(1)
        ->and($output)->toContain('FAIL DKIM brevo1')
        ->and($output)->toContain('revoked');
});

it('accepts an app-side DKIM TXT and rejects usage errors with exit 2', function () {
    $dir = deliverabilityDnsFixtureDir(deliverabilityDnsVendorRecords([
        'TXT mail._domainkey.client.example' => '"v=DKIM1; k=rsa; p='.str_repeat('B', 64)."\"\n",
    ]));

    [$exit, $output] = runDeliverabilityDnsChecker($dir, [
        'client.example',
        '--dkim-selector', 'mail',
    ]);

    expect($exit)->toBe(0)
        ->and($output)->toContain('app-side TXT at mail._domainkey.client.example');

    [$exit] = runDeliverabilityDnsChecker($dir, []);
    expect($exit)->toBe(2);

    [$exit] = runDeliverabilityDnsChecker($dir, ['client.example', '--expect-dmarc-policy', 'reject-all']);
    expect($exit)->toBe(2);
});

it('records the 2026-12-16 vendor DNS re-verification without claiming seeds or a ramp', function () {
    $runbook = (string) file_get_contents(dirname(__DIR__, 3).'/docs/ops/email-deliverability.md');

    expect($runbook)->toContain('scripts/check-deliverability-dns.sh')
        ->and($runbook)->toContain('re-verified 2026-12-16')
        ->and($runbook)->toContain('**Inbox placement unproven**');

    // The ramp has not happened: the vendor row still publishes p=none and
    // names the rua review as the gate, rather than a quarantine date.
    expect($runbook)->toContain('`p=none`, `rua` to the provider\'s DMARC address, published 2026-10-23; ramp not yet executed');
});
