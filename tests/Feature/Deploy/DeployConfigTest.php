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

test('the worker overrides the image entrypoint and runs queue:work', function () {
    $worker = deploy_service('worker');

    // The image ENTRYPOINT runs migrate --force and, on a fresh box, migrate:fresh.
    expect($worker['entrypoint'])->toBe(['php'])
        ->and($worker['command'])->toContain('queue:work')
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
