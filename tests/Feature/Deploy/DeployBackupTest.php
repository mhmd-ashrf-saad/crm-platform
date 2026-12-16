<?php

use Symfony\Component\Process\Process;

/**
 * Behavioural tests for the deploy backup staging + scratch-volume rehearsal
 * scripts (crm-goz). The staging script is exercised against a stub `docker`
 * on PATH, so its discovery, validation, manifest and loud-failure behaviour
 * are proved without a database; the rehearsal script is run for real up to
 * the point where it would touch docker (it validates the staged set first).
 */
function deploy_backup_stub_docker(string $dir, string $databasesFixture): string
{
    $stub = <<<'BASH'
#!/usr/bin/env bash
# Stub docker for DeployBackupTest: answers only the calls the two deploy
# backup scripts make, keyed on the SQL / subcommand in argv.
args="$*"
case "$args" in
    *inspect*Running*)
        printf 'true\n'
        exit 0
        ;;
    *inspect*)
        printf 'MYSQL_ROOT_PASSWORD=fake-root-password\nMYSQL_DATABASE=client_a\n'
        exit 0
        ;;
    *mysqldump*)
        db='unknown'
        prev=''
        for a in "$@"; do
            if [ "$prev" = '--databases' ]; then db="$a"; fi
            prev="$a"
        done
        printf -- '-- MySQL dump for %s\nCREATE TABLE `users` (id int);\nINSERT INTO `users` VALUES (1),(2);\n-- Dump completed on stub\n' "$db"
        exit 0
        ;;
esac
case "$args" in
    *"SHOW DATABASES"*)
        cat "__DATABASES_FIXTURE__"
        exit 0
        ;;
    *"table_name IN"*)
        printf 'leads\nusers\n'
        exit 0
        ;;
    *"UNION ALL"*)
        printf 'leads\t5\nusers\t2\n'
        exit 0
        ;;
    *"COUNT(*) FROM information_schema.tables"*)
        printf '3\n'
        exit 0
        ;;
    *)
        printf 'stub docker: unhandled call: %s\n' "$args" >&2
        exit 9
        ;;
esac
BASH;

    $fixture = $dir.'/databases.txt';
    file_put_contents($fixture, $databasesFixture);
    $stub = str_replace('__DATABASES_FIXTURE__', $fixture, $stub);
    $path = $dir.'/docker';
    file_put_contents($path, $stub);
    chmod($path, 0755);

    return $path;
}

function deploy_backup_run(array $env, string $command): array
{
    $process = new Process(
        ['bash', '-c', $command],
        base_path(),
        $env + ['PATH' => getenv('PATH')],
    );
    $process->setTimeout(60);
    $process->run();

    return [$process->getExitCode(), $process->getOutput(), $process->getErrorOutput()];
}

/**
 * @return array{0: string, 1: string} [stub dir, staging dir]
 */
function deploy_backup_sandbox(string $databasesFixture): array
{
    $dir = sys_get_temp_dir().'/crm-goz-test-'.bin2hex(random_bytes(6));
    mkdir($dir.'/bin', 0700, true);
    mkdir($dir.'/staging', 0700, true);
    deploy_backup_stub_docker($dir.'/bin', $databasesFixture);

    return [$dir.'/bin', $dir.'/staging'];
}

test('backup-databases stages every non-system database with a manifest', function () {
    [$bin, $staging] = deploy_backup_sandbox("mysql\nclient_a\ninformation_schema\nclient_b\nperformance_schema\nsys\n");

    [$code, $out, $err] = deploy_backup_run([
        'PATH' => $bin.':'.getenv('PATH'),
        'SIJILNA_DB_CONTAINER' => 'stub-db',
        'SIJILNA_STAGING_DIR' => $staging,
    ], 'bash deploy/backup-databases.sh');

    expect($code)->toBe(0, $out.$err)
        ->and($out)->toContain('OK 2 database(s) staged')
        ->and(file_exists($staging.'/client_a.sql'))->toBeTrue()
        ->and(file_exists($staging.'/client_b.sql'))->toBeTrue()
        ->and(file_exists($staging.'/mysql.sql'))->toBeFalse()
        ->and(file_exists($staging.'/client_a.manifest'))->toBeTrue();

    $manifest = (string) file_get_contents($staging.'/client_a.manifest');
    expect($manifest)->toContain('database=client_a')
        ->and($manifest)->toContain('tables=3')
        ->and($manifest)->toContain('rows_users=2')
        ->and($manifest)->toContain('rows_leads=5')
        ->and($manifest)->toContain('counts_stable=yes');

    $dump = (string) file_get_contents($staging.'/client_a.sql');
    expect($dump)->toContain('-- Dump completed')
        ->and($dump)->toContain('-- MySQL dump for client_a');

    // The manifest sha must describe the staged file (the rehearsal checks it).
    $sha = preg_match('/^sha256=([a-f0-9]{64})$/m', $manifest, $m) === 1
        ? $m[1]
        : '';
    expect($sha)->not->toBe('')
        ->and(hash_file('sha256', $staging.'/client_a.sql'))->toBe($sha);
});

test('backup-databases fails loud when discovery finds no database', function () {
    [$bin, $staging] = deploy_backup_sandbox("mysql\ninformation_schema\nperformance_schema\nsys\n");

    [$code, $out, $err] = deploy_backup_run([
        'PATH' => $bin.':'.getenv('PATH'),
        'SIJILNA_DB_CONTAINER' => 'stub-db',
        'SIJILNA_STAGING_DIR' => $staging,
    ], 'bash deploy/backup-databases.sh');

    expect($code)->not->toBe(0)
        ->and($err)->toContain('FAIL')
        ->and($err)->toContain('no database to dump')
        ->and(glob($staging.'/*.sql') ?: [])->toBe([]);
});

test('backup-databases refuses a system database named explicitly', function () {
    [$bin, $staging] = deploy_backup_sandbox("client_a\n");

    [$code, $out, $err] = deploy_backup_run([
        'PATH' => $bin.':'.getenv('PATH'),
        'SIJILNA_DB_CONTAINER' => 'stub-db',
        'SIJILNA_STAGING_DIR' => $staging,
        'SIJILNA_BACKUP_DATABASES' => 'mysql',
    ], 'bash deploy/backup-databases.sh');

    expect($code)->not->toBe(0)
        ->and($err)->toContain('system database')
        ->and(file_exists($staging.'/mysql.sql'))->toBeFalse();
});

test('backup-databases --list prints discovered databases and writes nothing', function () {
    [$bin, $staging] = deploy_backup_sandbox("mysql\nclient_a\nclient_b\n");

    [$code, $out, $err] = deploy_backup_run([
        'PATH' => $bin.':'.getenv('PATH'),
        'SIJILNA_DB_CONTAINER' => 'stub-db',
        'SIJILNA_STAGING_DIR' => $staging,
    ], 'bash deploy/backup-databases.sh --list');

    expect($code)->toBe(0, $out.$err)
        ->and($out)->toContain("client_a\nclient_b")
        ->and(glob($staging.'/*.sql') ?: [])->toBe([]);
});

test('restore-rehearsal-volume fails before touching docker when nothing is staged', function () {
    [$bin, $staging] = deploy_backup_sandbox("client_a\n");

    [$code, $out, $err] = deploy_backup_run([
        'SIJILNA_STAGING_DIR' => $staging,
    ], 'bash deploy/restore-rehearsal-volume.sh');

    expect($code)->not->toBe(0)
        ->and($err)->toContain('no manifests');
});

test('restore-rehearsal-volume refuses a dump whose sha256 disagrees with its manifest', function () {
    [$bin, $staging] = deploy_backup_sandbox("mysql\nclient_a\n");

    [$code] = deploy_backup_run([
        'PATH' => $bin.':'.getenv('PATH'),
        'SIJILNA_DB_CONTAINER' => 'stub-db',
        'SIJILNA_STAGING_DIR' => $staging,
    ], 'bash deploy/backup-databases.sh');
    expect($code)->toBe(0);

    file_put_contents($staging.'/client_a.sql', "-- tampered\n");

    [$code, $out, $err] = deploy_backup_run([
        'SIJILNA_STAGING_DIR' => $staging,
    ], 'bash deploy/restore-rehearsal-volume.sh');

    expect($code)->not->toBe(0)
        ->and($err)->toContain('sha256 mismatch');
});

test('restore-rehearsal-volume refuses the live container and volume as scratch names', function () {
    [$bin, $staging] = deploy_backup_sandbox("mysql\nclient_a\n");

    [$code] = deploy_backup_run([
        'PATH' => $bin.':'.getenv('PATH'),
        'SIJILNA_DB_CONTAINER' => 'stub-db',
        'SIJILNA_STAGING_DIR' => $staging,
    ], 'bash deploy/backup-databases.sh');
    expect($code)->toBe(0);

    [$code, $out, $err] = deploy_backup_run([
        'SIJILNA_STAGING_DIR' => $staging,
        'SIJILNA_SCRATCH_CONTAINER' => 'sijilna-db',
    ], 'bash deploy/restore-rehearsal-volume.sh');

    expect($code)->not->toBe(0)
        ->and($err)->toContain('rehearsal');
});

test('both deploy backup scripts parse cleanly', function () {
    foreach (['deploy/backup-databases.sh', 'deploy/restore-rehearsal-volume.sh'] as $script) {
        [$code, $out, $err] = deploy_backup_run([], "bash -n {$script}");
        expect($code)->toBe(0, "{$script}: {$out}{$err}");
    }
});
