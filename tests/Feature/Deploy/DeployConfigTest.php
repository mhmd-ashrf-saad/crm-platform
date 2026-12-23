<?php

use Symfony\Component\Yaml\Yaml;

function deploy_source(string $relative): string
{
    $path = base_path($relative);

    expect(file_exists($path))->toBeTrue("{$relative} is missing");

    return (string) file_get_contents($path);
}

function deploy_service(string $name): array
{
    $compose = Yaml::parseFile(base_path('deploy/docker-compose.yml'));

    expect($compose['services'])->toHaveKey($name);

    return $compose['services'][$name];
}

function deploy_shell_function(string $source, string $name): string
{
    if (preg_match('/^'.$name.'\(\) \{\n(.*?)^\}/ms', $source, $matches) !== 1) {
        return '';
    }

    return $matches[1];
}

test('the image installs pcntl, which queue:work needs to handle SIGTERM', function () {
    $dockerfile = deploy_source('deploy/docker/php.Dockerfile');

    $start = strpos($dockerfile, 'docker-php-ext-install');
    $end = strpos($dockerfile, ';', (int) $start);

    expect($start)->not->toBeFalse()
        ->and($end)->not->toBeFalse();

    $installed = preg_split('/\s+/', substr($dockerfile, (int) $start, (int) $end - (int) $start));

    expect($installed)->toContain('pcntl')
        ->and($installed)->toContain('pdo_mysql');
});

test('the deploy template queues non-mail work on the database driver', function () {
    expect(deploy_source('deploy/.env.deploy.example'))
        ->toMatch('/^QUEUE_CONNECTION=database$/m');

    $local = deploy_source('.env.example');

    expect($local)->toMatch('/^QUEUE_CONNECTION=sync$/m');
});

test('the worker overrides the image entrypoint and runs queue:work', function () {
    $worker = deploy_service('worker');

    // The image ENTRYPOINT runs migrate --force and, on a fresh box, migrate:fresh.
    expect($worker['entrypoint'])->toBe(['php'])
        ->and($worker['command'])->toContain('queue:work')
        ->and($worker['command'])->toContain('database')
        ->and($worker['command'])->toContain('--queue=default')
        ->and($worker['command'])->toContain('--tries=1')
        ->and($worker['command'])->toContain('--timeout=60')
        ->and($worker['command'])->toContain('--memory=192');
});

test('the worker runs as uid 33, restarts, and is health-checked without a port', function () {
    $worker = deploy_service('worker');

    expect((string) $worker['user'])->toBe('33:33')
        ->and($worker['restart'])->toBe('unless-stopped')
        ->and($worker['env_file'])->toBe('.env')
        ->and($worker['depends_on'])->toHaveKey('db')
        ->and($worker['image'])->toBe('${SIJILNA_IMAGE:-sijilna-app}:latest')
        ->and($worker['container_name'])->toBe('${SIJILNA_PROJECT:-sijilna}-worker')
        ->and($worker)->not->toHaveKey('ports')
        ->and(implode(' ', $worker['healthcheck']['test']))->toContain('/proc/1/cmdline')
        ->and(implode(' ', $worker['healthcheck']['test']))->toContain('queue:work');
});

test('deploy.sh moves the worker onto the new tag and keeps it in the health gate', function () {
    $script = deploy_source('deploy/deploy.sh');

    expect($script)->toContain('WORKER_CONTAINER="sijilna-worker"')
        ->and($script)->toContain('CONTAINERS="sijilna-db sijilna-app sijilna-worker sijilna-web"')
        ->and($script)->toContain('ensure_on_latest "$WORKER_CONTAINER" worker');

    expect(deploy_shell_function($script, 'deploy_forward'))->toContain('ensure_worker_on_latest');
    expect(deploy_shell_function($script, 'rollback'))->toContain('ensure_worker_on_latest');
});

test('the scheduler ships as a per-minute systemd timer with no calendar line', function () {
    $timer = deploy_source('scripts/systemd/sijilna-schedule.timer');

    expect($timer)->toContain('OnBootSec=1min')
        ->and($timer)->toContain('OnUnitActiveSec=1min')
        ->and($timer)->toContain('Unit=sijilna-schedule.service')
        ->and($timer)->toContain('WantedBy=timers.target')
        ->and($timer)->not->toContain('OnCalendar=');
});

test('the scheduler unit runs schedule:run as www-data in the app container', function () {
    $service = deploy_source('scripts/systemd/sijilna-schedule.service');
    $installed = str_replace('@CHECKOUT@', '/opt/sijilna/app', $service);

    expect($service)->toContain('User=mohamed')
        ->and($service)->toContain('Type=oneshot')
        ->and($installed)->toContain('WorkingDirectory=/opt/sijilna/app')
        ->and($installed)->toContain(
            'docker compose -f /opt/sijilna/app/deploy/docker-compose.yml exec -T app '
            .'setpriv --reuid=www-data --regid=www-data --clear-groups php artisan schedule:run'
        );
});

test('deploy.sh reloads nginx because it resolves the app upstream only once', function () {
    // `fastcgi_pass app:9000` is resolved when nginx loads its configuration, not per
    // request, so a recreated app container leaves the cached address behind (crm-2gz).
    expect(deploy_source('deploy/docker/nginx.conf'))->toContain('fastcgi_pass app:9000;');

    $reload = deploy_shell_function(deploy_source('deploy/deploy.sh'), 'reload_web_nginx_if_app_moved');

    expect($reload)->toContain('compose exec -T web nginx -s reload')
        // A web container that is not up yet must not abort the deploy: the health
        // gate decides whether it stands.
        ->and($reload)->toContain('WARNING')
        ->and($reload)->not->toContain('return 1');
});

test('the nginx reload is conditional and reachable from the forward and rollback paths', function () {
    $script = deploy_source('deploy/deploy.sh');

    // ensure_on_latest() is what knows a replacement happened; nothing else reloads.
    expect(deploy_shell_function($script, 'ensure_on_latest'))->toContain('APP_RECREATED=1');
    expect(deploy_shell_function($script, 'reload_web_nginx_if_app_moved'))->toContain('((moved == 0))');

    expect(deploy_shell_function($script, 'deploy_forward'))->toContain('reload_web_nginx_if_app_moved')
        ->and(deploy_shell_function($script, 'rollback'))->toContain('reload_web_nginx_if_app_moved');
});

test('the entrypoint names the installer fence recovery path instead of promising a wipe', function () {
    $entrypoint = deploy_source('deploy/docker/entrypoint.sh');

    expect($entrypoint)->not->toContain('installing the schema (the installer runs migrate:fresh)')
        ->and($entrypoint)->toContain('the installer refused')
        ->and($entrypoint)->toContain('touch storage/installed')
        ->and($entrypoint)->toContain('sudo touch /opt/sijilna/app/storage/installed');
});

test('the entrypoint never opts into the wipe and never creates the marker itself', function () {
    $entrypoint = deploy_source('deploy/docker/entrypoint.sh');

    expect($entrypoint)->not->toContain('--discard-existing-data');
    expect(preg_match('/^\s*touch\s/m', $entrypoint))->toBe(0);
});

test('the entrypoint exits explicitly, because `if !` has already disabled errexit', function () {
    $entrypoint = deploy_source('deploy/docker/entrypoint.sh');

    $start = strpos($entrypoint, 'if [ -f "$APP_DIR/storage/installed" ]; then');
    expect($start)->not->toBeFalse();

    $end = strpos($entrypoint, "\nfi\n", (int) $start);
    expect($end)->not->toBeFalse();

    $branch = substr($entrypoint, (int) $start, (int) $end - (int) $start);

    expect($branch)->toContain('if ! APP_ENV=local run_artisan sijilna:install')
        ->and($branch)->toContain('exit 1')
        ->and($branch)->not->toContain('exec php-fpm');

    expect(strpos($branch, 'the installer refused'))->toBeLessThan(strpos($branch, 'exit 1'));
});

test('provision-dev.sh refuses --reinstall unless the wipe is opted into explicitly', function () {
    $output = [];
    $status = 0;

    exec('bash '.escapeshellarg(base_path('scripts/provision-dev.sh')).' --reinstall 2>&1', $output, $status);

    $text = implode("\n", $output);

    expect($status)->toBe(1)
        ->and($text)->toContain('--reinstall was given without --discard-existing-data')
        ->and($text)->toContain('touch '.base_path('storage/installed'))
        ->and($text)->toContain('--reinstall --discard-existing-data');
});

test('provision-dev.sh refuses before composer runs and before any config cache is cleared', function () {
    $source = deploy_source('scripts/provision-dev.sh');

    $refusal = strpos($source, '--reinstall was given without --discard-existing-data');
    $composer = strpos($source, 'composer install');
    $clear = strpos($source, 'artisan config:clear');

    expect($refusal)->not->toBeFalse()
        ->and($composer)->not->toBeFalse()
        ->and($clear)->not->toBeFalse()
        ->and($refusal)->toBeLessThan($composer)
        ->and($refusal)->toBeLessThan($clear);
});

test('provision-dev.sh forwards --discard-existing-data only behind its own opt-in', function () {
    $source = deploy_source('scripts/provision-dev.sh');

    $installer = '';

    foreach (explode("\n", $source) as $line) {
        if (str_contains($line, 'sijilna:install --skip-env-check')) {
            $installer .= $line."\n";
        }
    }

    expect($installer)->toContain('"${DISCARD_ARGS[@]}"')
        ->and($installer)->not->toContain('--discard-existing-data')
        ->and($source)->toContain('if [ "$DISCARD_EXISTING_DATA" -eq 1 ]; then')
        ->and($source)->toContain('DISCARD_ARGS=(--discard-existing-data)')
        ->and($source)->toContain('--reinstall --discard-existing-data given: the installer runs migrate:fresh and WILL ERASE');
});

test('the web container is health-checked through the nginx-only /healthz endpoint', function () {
    $web = deploy_service('web');

    expect($web)->toHaveKey('healthcheck')
        ->and(implode(' ', $web['healthcheck']['test']))->toContain('http://127.0.0.1/healthz')
        ->and(deploy_source('deploy/docker/nginx.conf'))->toContain('location = /healthz');
});

test('deploy.sh gates on the parsed nginx config digest, not only the mounted file', function () {
    $script = deploy_source('deploy/deploy.sh');

    expect(deploy_shell_function($script, 'parsed_conf_digest'))->toContain('nginx -T')
        ->and(deploy_shell_function($script, 'expected_parsed_conf_digest'))->toContain('docker run --rm')
        ->and(deploy_shell_function($script, 'expected_parsed_conf_digest'))->toContain('nginx -T')
        ->and(deploy_shell_function($script, 'assert_web_conf_served'))->toContain('parsed_conf_digest')
        ->and(deploy_shell_function($script, 'assert_web_conf_served'))->toContain('expected_parsed_conf_digest');
});

function run_expected_parsed_conf_digest_with_stub_docker(bool $inspectFails): array
{
    $script = deploy_source('deploy/deploy.sh');
    $dir = sys_get_temp_dir().'/crm-8kb-'.uniqid();
    mkdir($dir.'/app/deploy/docker', 0777, true);
    mkdir($dir.'/bin');
    file_put_contents($dir.'/app/deploy/docker/nginx.conf', "server { listen 80; }\n");
    file_put_contents($dir.'/docker.log', '');

    $stub = <<<'BASH'
#!/usr/bin/env bash
printf '%s\n' "$*" >> "$DOCKER_LOG"
if [[ "$1" == "inspect" ]]; then
    if [[ "${INSPECT_FAILS:-0}" == "1" ]]; then
        exit 1
    fi
    printf '%s\n' 'sha256:running-web-image-id'
    exit 0
fi
if [[ "$1" == "run" ]]; then
    printf 'entrypoint banner\n# configuration file /etc/nginx/nginx.conf:\nserver { listen 80; }\n'
    exit 0
fi
exit 1
BASH;
    file_put_contents($dir.'/bin/docker', $stub);
    chmod($dir.'/bin/docker', 0755);

    $harness = 'set -uo pipefail'."\n"
        .'APP_DIR='.escapeshellarg($dir.'/app')."\n"
        .'NGINX_CONF_FILE="deploy/docker/nginx.conf"'."\n"
        .'NGINX_CONF_MOUNT="/etc/nginx/conf.d/default.conf"'."\n"
        .'INSTANCE_PROJECT="sijilna"'."\n"
        .'WEB_CONTAINER="sijilna-web"'."\n"
        .'WEB_IMAGE="nginx:alpine"'."\n"
        .'nginx_conf_path() {'."\n".deploy_shell_function($script, 'nginx_conf_path')."\n}\n"
        .'expected_parsed_conf_digest() {'."\n".deploy_shell_function($script, 'expected_parsed_conf_digest')."\n}\n"
        .'out="$(expected_parsed_conf_digest 2>/dev/null)" || exit 1'."\n"
        .'printf \'%s\\n\' "$out"'."\n";
    file_put_contents($dir.'/harness.sh', $harness);

    $output = [];
    $status = 0;
    $env = 'PATH='.escapeshellarg($dir.'/bin:'.getenv('PATH'))
        .' DOCKER_LOG='.escapeshellarg($dir.'/docker.log')
        .' INSPECT_FAILS='.($inspectFails ? '1' : '0');
    exec($env.' bash '.escapeshellarg($dir.'/harness.sh').' 2>&1', $output, $status);
    $log = (string) file_get_contents($dir.'/docker.log');
    exec('rm -rf '.escapeshellarg($dir));

    return ['status' => $status, 'output' => trim(implode("\n", $output)), 'log' => $log];
}

test('the expected parsed digest runs its throwaway from the running web container image, not the floating tag', function () {
    $result = run_expected_parsed_conf_digest_with_stub_docker(inspectFails: false);

    $expectedDigest = hash('sha256', "# configuration file /etc/nginx/nginx.conf:\nserver { listen 80; }\n");

    expect($result['status'])->toBe(0)
        ->and($result['output'])->toBe($expectedDigest)
        ->and($result['log'])->toContain('inspect -f {{.Image}} sijilna-web')
        ->and($result['log'])->toContain('run --rm --network sijilna_default')
        ->and($result['log'])->toContain('sha256:running-web-image-id nginx -T')
        ->and($result['log'])->not->toContain('nginx:alpine');
});

test('the expected parsed digest fails closed when the running web image cannot be resolved', function () {
    $result = run_expected_parsed_conf_digest_with_stub_docker(inspectFails: true);

    // No fallback to the floating tag: no throwaway is run at all, so the
    // caller's empty digest fails the gate instead of comparing cross-image.
    expect($result['status'])->not->toBe(0)
        ->and($result['output'])->toBe('')
        ->and($result['log'])->toContain('inspect -f {{.Image}} sijilna-web')
        ->and($result['log'])->not->toContain('run --rm')
        ->and($result['log'])->not->toContain('nginx:alpine');
});

test('an nginx-only tag skips the image build, and composer files never skip it', function () {
    $script = deploy_source('deploy/deploy.sh');

    preg_match('/NON_IMAGE_GLOBS=\((.*?)\)/s', $script, $matches);
    $globs = $matches[1] ?? '';

    expect($globs)->toContain("'deploy/docker/nginx.conf'")
        ->and($globs)->not->toContain('composer.lock')
        ->and($globs)->not->toContain('composer.json')
        ->and(deploy_source('.dockerignore'))->toContain('deploy/docker/nginx.conf')
        ->and(deploy_shell_function($script, 'deploy_forward'))->toContain('docker image inspect "$IMAGE:latest"');
});

test('deploy-tag excludes both checker jobs by name, guarded to the Actions app', function () {
    $workflow = deploy_source('.github/workflows/deploy-tag.yml');

    expect($workflow)->toContain('.name != "Tag the commit as deployable"')
        ->and($workflow)->toContain('.name != "Reconcile"')
        ->and($workflow)->toContain('(.app.name // "") != "GitHub Actions"')
        ->and($workflow)->toContain('.name != "Reconcile Deploy Tags"');
});

test('every container log is capped by the shared json-file rotation (crm-2aw)', function () {
    // Without `logging:`, Docker's json-file driver grows each container's
    // stdout log without limit; nginx and PHP-FPM both write there.
    foreach (['db', 'app', 'worker', 'web'] as $service) {
        $logging = deploy_service($service)['logging'] ?? null;

        expect($logging)->not->toBeNull("{$service} has no logging cap")
            ->and($logging['driver'])->toBe('json-file')
            ->and($logging['options']['max-size'])->toBe('10m')
            ->and((string) $logging['options']['max-file'])->toBe('5');
    }
});

test('uploads live on the host storage mount, outside every image (crm-2aw)', function () {
    // app and worker write uploads through the `public` disk and web serves
    // them: all three reach the checkout's storage/, so a rebuild or a
    // redeploy never takes the files with the old container layer.
    expect(deploy_service('app')['volumes'])->toContain('../storage:/var/www/html/storage')
        ->and(deploy_service('worker')['volumes'])->toContain('../storage:/var/www/html/storage')
        ->and(deploy_service('web')['volumes'])->toContain('../storage:/var/www/html/storage:ro');
});

test('the application log ends at the daily handler with a stated retention (crm-2aw)', function () {
    // The stack used to end at `single`, one file growing without limit; the
    // daily handler writes one file per day and deletes past the retention.
    expect(config('logging.channels.stack.channels'))->toBe(['daily'])
        ->and((int) config('logging.channels.daily.days'))->toBe(14)
        ->and(config('logging.channels.daily.driver'))->toBe('daily');
});

test('the disk check ships as an hourly user timer with a persistent catch-up (crm-2aw)', function () {
    $timer = deploy_source('scripts/systemd/sijilna-disk-check.timer');
    $service = deploy_source('scripts/systemd/sijilna-disk-check.service');

    expect($timer)->toContain('OnCalendar=hourly')
        ->and($timer)->toContain('Persistent=true')
        ->and($timer)->toContain('Unit=sijilna-disk-check.service')
        ->and($service)->toContain('ExecStart=/bin/bash @CHECKOUT@/scripts/check-disk-usage.sh')
        ->and(deploy_source('scripts/check-disk-usage.sh'))->toContain('DISK_WARN_PERCENT');
});

test('provision-dev.sh gets past the refusal only with the opt-in, and its dry run writes nothing', function () {
    $output = [];
    $status = 0;

    exec(
        'bash '.escapeshellarg(base_path('scripts/provision-dev.sh'))
        .' --reinstall --discard-existing-data --check-env 2>&1',
        $output,
        $status
    );

    $text = implode("\n", $output);

    expect($status)->toBe(0)
        ->and($text)->not->toContain('--reinstall was given without --discard-existing-data')
        ->and($text)->toContain('check-env: read-only - nothing was written');
});

test('the bundled db service stays in the main compose file, untouched by external mode', function () {
    // The external-MySQL path is additive (an override file): the live
    // instance and deploy.sh resolve the main file exactly as before, so the
    // db service must carry no profile and app/worker must still depend on it.
    $db = deploy_service('db');

    expect($db)->not->toHaveKey('profiles')
        ->and(deploy_service('app')['depends_on'])->toHaveKey('db')
        ->and(deploy_service('worker')['depends_on'])->toHaveKey('db');
});

test('the external compose override disables db and un-waits app and worker', function () {
    // Not parsed with Symfony YAML: the !reset tag is a Compose extension.
    $override = deploy_source('deploy/docker-compose.external-db.yml');

    expect($override)->toContain("profiles: ['sijilna-external-db']")
        ->and(substr_count($override, 'depends_on: !reset []'))->toBe(2)
        ->and(substr_count($override, "- 'host.docker.internal:host-gateway'"))->toBe(2);
});

test('provision-instance.sh checks an external server read-only before it can write', function () {
    $script = deploy_source('deploy/provision-instance.sh');
    $check = deploy_shell_function($script, 'check_external_mysql');

    expect($check)->toContain('information_schema.SCHEMATA')
        ->and($check)->toContain('information_schema.TABLES')
        ->and($check)->toContain('CREATE DATABASE IF NOT EXISTS')
        ->and($check)->toContain('storage/installed')
        ->and($check)->toContain('migrate:fresh')
        // The non-disturbance half of the contract: the check may create the
        // one named database, and it may never drop or alter anything.
        ->and($check)->not->toMatch('/\bDROP\b|\bTRUNCATE\b|\bALTER\b|\bGRANT\b|\bREVOKE\b|\bDELETE\b/');

    expect(deploy_shell_function($script, 'run_mysql'))->toContain('MYSQL_PWD')
        ->and(deploy_shell_function($script, 'run_mysql'))->not->toContain('--password');
});

test('provision-instance.sh requires the operator password in external mode and translates loopback', function () {
    $script = deploy_source('deploy/provision-instance.sh');

    expect($script)->toContain('require_env SIJILNA_DB_PASSWORD "$DB_PASSWORD"')
        ->and($script)->toContain('host.docker.internal')
        ->and(deploy_shell_function($script, 'assert_external_compose'))->toContain("grep -qx 'db'");
});

test('provision-instance.sh refuses a non-numeric external MySQL port before docker is consulted', function () {
    $output = [];
    $status = 0;
    $env = [
        'SIJILNA_INSTANCE_HOSTNAME' => 'crm-s42smoke.example.com',
        'SIJILNA_INSTANCE_DIR' => sys_get_temp_dir().'/s42-instance',
        'SIJILNA_PROJECT' => 's42-smoke',
        'SIJILNA_WEB_PORT' => '3199',
        'SIJILNA_DB_NAME' => 's42_target',
        'SIJILNA_DB_USER' => 's42app',
        'SIJILNA_DB_HOST' => '127.0.0.1',
        'SIJILNA_DB_PORT' => 'notaport',
        'SIJILNA_DB_PASSWORD' => 'testpass123456',
        'SIJILNA_ADMIN_EMAIL' => 'admin@client.test',
        'SIJILNA_ADMIN_PASSWORD' => 'testpass123456',
    ];
    $prefix = 'env -u COMPOSE_PROJECT_NAME ';
    foreach ($env as $key => $value) {
        $prefix .= $key.'='.escapeshellarg($value).' ';
    }
    exec($prefix.'bash '.escapeshellarg(base_path('deploy/provision-instance.sh')).' --dry-run 2>&1', $output, $status);

    expect($status)->toBe(1)
        ->and(implode("\n", $output))->toContain('SIJILNA_DB_PORT must be a number');
});

test('every deployment service interpolates an optional memory limit defaulting to unbounded', function () {
    foreach ([
        'db' => 'SIJILNA_DB_MEMORY_LIMIT',
        'app' => 'SIJILNA_APP_MEMORY_LIMIT',
        'worker' => 'SIJILNA_WORKER_MEMORY_LIMIT',
        'web' => 'SIJILNA_WEB_MEMORY_LIMIT',
    ] as $service => $variable) {
        expect((string) (deploy_service($service)['mem_limit'] ?? ''))
            ->toBe('${'.$variable.':-0}');
    }
});

test('docker compose renders a set memory limit and none when unset', function () {
    [$composeStatus] = [0];
    $probe = [];
    exec('command -v docker >/dev/null 2>&1 && docker compose version >/dev/null 2>&1', $probe, $composeStatus);
    if ($composeStatus !== 0) {
        $this->markTestSkipped('docker compose is not available in this environment');
    }

    // Compose refuses to render while the app service's env_file is absent;
    // in a real deployment deploy/.env is the documented symlink to ../.env.
    $link = base_path('deploy/.env');
    $createdLink = false;
    if (! file_exists($link) && file_exists(base_path('.env'))) {
        symlink(base_path('.env'), $link);
        $createdLink = true;
    }

    $env = 'DB_DATABASE=test DB_USERNAME=test DB_PASSWORD=testpass123 DB_ROOT_PASSWORD=testroot123 ';
    $flags = '-f '.escapeshellarg(base_path('deploy/docker-compose.yml')).' config';

    $unset = [];
    $unsetStatus = 0;
    exec($env.'docker compose '.$flags.' 2>/dev/null', $unset, $unsetStatus);
    $set = [];
    $setStatus = 0;
    exec($env.'SIJILNA_DB_MEMORY_LIMIT=512m SIJILNA_APP_MEMORY_LIMIT=1g docker compose '.$flags.' 2>/dev/null', $set, $setStatus);

    $unsetText = implode("\n", $unset);
    $setText = implode("\n", $set);

    // 512m in bytes; an unset limit must render no mem_limit at all so the
    // historical unbounded stack is unchanged.
    if ($createdLink) {
        unlink($link);
    }

    expect($unsetStatus)->toBe(0)
        ->and($unsetText)->not->toContain('mem_limit')
        ->and($setStatus)->toBe(0)
        ->and($setText)->toContain('mem_limit: "536870912"')
        ->and($setText)->toContain('mem_limit: "1073741824"');
});

test('provisioning refuses a malformed or zero memory limit before touching docker', function () {
    $base = 'SIJILNA_INSTANCE_HOSTNAME=client.example.test SIJILNA_INSTANCE_DIR=/tmp/crm-0m1-nonexistent '
        .'SIJILNA_PROJECT=sijilna-0m1 SIJILNA_WEB_PORT=3199 SIJILNA_DB_NAME=sijilna_0m1 SIJILNA_DB_USER=sijilna_0m1 '
        ."SIJILNA_ADMIN_EMAIL='admin@client.test' SIJILNA_ADMIN_PASSWORD='password123' ";

    foreach (['SIJILNA_DB_MEMORY_LIMIT=12x' => 'must be a docker memory size', 'SIJILNA_APP_MEMORY_LIMIT=0' => 'would mean unlimited'] as $assignment => $message) {
        $output = [];
        $status = 0;
        exec($base.$assignment.' bash '.escapeshellarg(base_path('deploy/provision-instance.sh')).' --dry-run 2>&1', $output, $status);
        expect($status)->toBe(1)
            ->and(implode("\n", $output))->toContain($message);
    }

    $output = [];
    $status = 0;
    exec('SIJILNA_DB_MEMORY_LIMIT=bogus bash '.escapeshellarg(base_path('scripts/provision-dev.sh')).' --check-env 2>&1', $output, $status);
    expect($status)->toBe(1)
        ->and(implode("\n", $output))->toContain('SIJILNA_DB_MEMORY_LIMIT must be a docker memory size');
});

test('provision-dev.sh dry run reports a requested memory limit', function () {
    $output = [];
    $status = 0;
    exec(
        'SIJILNA_DB_MEMORY_LIMIT=512m bash '.escapeshellarg(base_path('scripts/provision-dev.sh')).' --check-env 2>&1',
        $output,
        $status
    );
    $text = implode("\n", $output);

    expect($status)->toBe(0)
        ->and($text)->toContain('SIJILNA_DB_MEMORY_LIMIT=512m')
        ->and($text)->toContain('check-env: read-only - nothing was written');
});

test('staging-rehearsal.sh --identity separates the staging identity from production', function () {
    $output = [];
    $status = 0;

    exec('bash '.escapeshellarg(base_path('deploy/staging-rehearsal.sh')).' --identity 2>&1', $output, $status);

    $text = implode("\n", $output);

    expect($status)->toBe(0)
        ->and($text)->toContain('sijilna-test')
        ->and($text)->toContain('crm-test.mohamedlabs.com')
        ->and($text)->toContain('127.0.0.1:3103')
        ->and($text)->toContain('sijilna_test')
        // Production is the compose defaults, stated beside staging so the two
        // loopback ports and projects can never be confused.
        ->and($text)->toContain('crm.mohamedlabs.com')
        ->and($text)->toContain('127.0.0.1:3102');
});

test('staging-rehearsal.sh refuses an unknown argument instead of guessing', function () {
    $output = [];
    $status = 0;

    exec('bash '.escapeshellarg(base_path('deploy/staging-rehearsal.sh')).' --launch-everything 2>&1', $output, $status);

    expect($status)->toBe(2)
        ->and(implode("\n", $output))->toContain('unknown argument');
});

test('the staging difference list states every area where staging is not production', function () {
    $doc = deploy_source('deploy/staging.md');

    // Each of these is a real divergence (see deploy/README.md "What is NOT
    // automated for a second instance"); a difference list that omits one
    // claims a staging rehearsal proved more than it did.
    foreach (['scheduler', 'backups', 'deploy.sh', 'Monitoring', 'Mail', 'Memory', 'TLS'] as $area) {
        expect($doc)->toContain($area);
    }

    expect($doc)->toContain('sijilna_test')
        ->and($doc)->toContain('3103')
        ->and($doc)->toContain('--require-live')
        ->and($doc)->toContain('is not evidence that staging exists');
});

test('live-proofs.sh proves the mechanisms and leaves the live proofs as operator skips', function () {
    $output = [];
    $status = 0;

    exec('bash '.escapeshellarg(base_path('deploy/live-proofs.sh')).' 2>&1', $output, $status);

    $text = implode("\n", $output);

    expect($status)->toBe(0)
        ->and($text)->toContain('crm-zg9')
        ->and($text)->toContain('crm-gp6')
        ->and($text)->toContain('crm-hlt')
        ->and($text)->toContain('crm-frj')
        ->and($text)->toContain('crm-251')
        ->and($text)->not->toContain('[FAIL]')
        // The three live proofs are operator steps (deploy/live-proofs.md);
        // a SKIP here must never read as a pass for the bead.
        ->and(substr_count($text, '[SKIP] live proof'))->toBe(3);
});

test('live-proofs.sh --require-live fails while the live proofs are outstanding', function () {
    $output = [];
    $status = 0;

    exec('bash '.escapeshellarg(base_path('deploy/live-proofs.sh')).' --require-live 2>&1', $output, $status);

    expect($status)->toBe(1)
        ->and(implode("\n", $output))->toContain('--require-live with outstanding live proofs');
});

test('live-proofs.sh refuses an unknown argument instead of guessing', function () {
    $output = [];
    $status = 0;

    exec('bash '.escapeshellarg(base_path('deploy/live-proofs.sh')).' --push-live 2>&1', $output, $status);

    expect($status)->toBe(2)
        ->and(implode("\n", $output))->toContain('unknown argument');
});

test('the live proofs runbook states every operator proof and its evidence', function () {
    $doc = deploy_source('deploy/live-proofs.md');

    foreach (['crm-zg9', 'crm-gp6', 'crm-hlt', 'crm-frj', 'crm-251'] as $bead) {
        expect($doc)->toContain($bead);
    }

    expect($doc)->toContain('deploy-<short sha>')
        ->and($doc)->toContain('parsed config digest mismatch')
        ->and($doc)->toContain('build: skipped, no image inputs changed')
        ->and($doc)->toContain('http://127.0.0.1/healthz')
        ->and($doc)->toContain('--require-live')
        ->and($doc)->toContain('must never be recorded as closing the bead');
});

test('deploy.sh statically wires changed data patches as a rollback dump trigger', function () {
    $script = deploy_source('deploy/deploy.sh');
    $function = deploy_shell_function($script, 'data_patches_changed');

    expect($function)->toContain('*src/DataPatches/*.php')
        ->and($function)->toContain('*src/DataPatch/*.php')
        ->and($function)->toContain('packages/Webkul/Core/src/Console/Commands/DataPatches.php')
        ->and($script)->toContain('data_patches_changed "$PREV_REF" "$TARGET"');
});
