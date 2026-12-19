<?php

use Symfony\Component\Process\Process;

function identity_guard_source(): string
{
    return (string) file_get_contents(base_path('deploy/deploy.sh'));
}

function identity_guard_function(string $source, string $name): string
{
    if (preg_match('/^'.$name.'\(\) \{\n(.*?)^\}/ms', $source, $matches) !== 1) {
        throw new RuntimeException("deploy.sh has no {$name}()");
    }

    return "{$name}() {\n{$matches[1]}}\n";
}

function identity_guard_run(string $envContents, array $exportedLines = []): array
{
    $source = identity_guard_source();
    if (preg_match('/^INSTANCE_IDENTITY_KEYS=\(\n(.*?)^\)$/ms', $source, $matches) !== 1) {
        throw new RuntimeException('deploy.sh has no INSTANCE_IDENTITY_KEYS array');
    }

    $dir = sys_get_temp_dir().'/crm-az6-guard-'.bin2hex(random_bytes(6));
    $appDir = $dir.'/app';
    mkdir($appDir.'/deploy', 0700, true);
    file_put_contents($appDir.'/.env', $envContents);

    $array = "INSTANCE_IDENTITY_KEYS=(\n{$matches[1]})\n";
    $functions = identity_guard_function($source, 'env_files_under_guard')
        .identity_guard_function($source, 'instance_keys_in')
        .identity_guard_function($source, 'refuse_instance_identity_keys');
    $exports = implode("\n", $exportedLines);

    $harness = <<<BASH
set -euo pipefail
die() { printf 'REFUSED: %s\n' "\$*"; exit 1; }
unset SIJILNA_PROJECT SIJILNA_DB_CONTAINER SIJILNA_APP_CONTAINER SIJILNA_WEB_CONTAINER SIJILNA_IMAGE SIJILNA_DB_VOLUME SIJILNA_WEB_PORT
APP_DIR='{$appDir}'
{$array}
{$functions}
{$exports}
refuse_instance_identity_keys
printf 'ALLOWED\n'
BASH;
    $harnessPath = $dir.'/harness.sh';
    file_put_contents($harnessPath, $harness);

    $process = new Process(['bash', $harnessPath], null, ['PATH' => (string) getenv('PATH')]);
    $process->setTimeout(60);
    $process->run();

    $result = [$process->getExitCode() ?? 1, $process->getOutput(), $process->getErrorOutput()];

    @unlink($appDir.'/.env');
    @rmdir($appDir.'/deploy');
    @rmdir($appDir);
    @unlink($harnessPath);
    @rmdir($dir);

    return $result;
}

test('the deploy guard refuses each instance-identity key in the live env file', function (string $key) {
    [$code, $out, $err] = identity_guard_run("{$key}=stray-value\n");

    expect($code)->toBe(1, $out.$err)
        ->and($out)->toContain('REFUSED:')
        ->and($out)->toContain($key)
        ->and($out)->toContain('/app/.env');
})->with([
    'SIJILNA_PROJECT',
    'SIJILNA_DB_CONTAINER',
    'SIJILNA_APP_CONTAINER',
    'SIJILNA_WEB_CONTAINER',
    'SIJILNA_IMAGE',
    'SIJILNA_DB_VOLUME',
    'SIJILNA_WEB_PORT',
]);

test('the deploy guard refuses an export-prefixed identity key in the live env file', function () {
    [$code, $out, $err] = identity_guard_run("export SIJILNA_PROJECT=sijilna-test\n");

    expect($code)->toBe(1, $out.$err)
        ->and($out)->toContain('REFUSED:')
        ->and($out)->toContain('SIJILNA_PROJECT');
});

test('the deploy guard allows feature and brand flags in the live env file', function () {
    $env = "APP_ENV=production\n"
        ."APP_KEY=base64:not-a-real-key\n"
        ."SIJILNA_MARKETING_HOME=true\n"
        ."SIJILNA_DEMO_INSTANCE=true\n"
        ."SIJILNA_DEMO_RESET_AT=03:00\n"
        ."SIJILNA_DEMO_URL=https://demo.example.test\n"
        ."SIJILNA_BRAND_NAME='Sijilna'\n"
        ."SIJILNA_BRAND_NAME_AR='سجلنا'\n"
        ."SIJILNA_BRAND_PRIMARY_COLOR='#0B3C5D'\n";

    [$code, $out, $err] = identity_guard_run($env);

    expect($code)->toBe(0, $out.$err)
        ->and($out)->toContain('ALLOWED')
        ->and($out)->not->toContain('REFUSED');
});

test('the deploy guard ignores commented-out identity keys', function () {
    [$code, $out, $err] = identity_guard_run("# SIJILNA_PROJECT=sijilna-test\n");

    expect($code)->toBe(0, $out.$err)
        ->and($out)->toContain('ALLOWED');
});

test('the deploy guard refuses an identity key exported into the environment', function () {
    [$code, $out, $err] = identity_guard_run('', ['export SIJILNA_WEB_PORT=3999']);

    expect($code)->toBe(1, $out.$err)
        ->and($out)->toContain('REFUSED:')
        ->and($out)->toContain('SIJILNA_WEB_PORT')
        ->and($out)->toContain('exported');
});

test('the deploy guard allows an exported feature flag', function () {
    [$code, $out, $err] = identity_guard_run('', ['export SIJILNA_MARKETING_HOME=true']);

    expect($code)->toBe(0, $out.$err)
        ->and($out)->toContain('ALLOWED');
});
