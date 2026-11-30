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
