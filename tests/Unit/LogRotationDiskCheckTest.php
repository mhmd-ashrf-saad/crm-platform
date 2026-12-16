<?php

use Monolog\Handler\RotatingFileHandler;
use Monolog\Level;
use Monolog\Logger;

/**
 * Log rotation retention (crm-2aw) and scripts/check-disk-usage.sh.
 *
 * Two mechanisms are proved here, each through the interface that uses it:
 *
 *  - the Monolog rotating handler that config/logging.php's `daily` channel
 *    selects, driven directly with synthetic dated files in a temp directory:
 *    on the first write of a new day only the newest retention-many daily
 *    files survive. (That `stack` really ends at `daily` with the
 *    stated 14 days is pinned in tests/Feature/Deploy/DeployConfigTest.php,
 *    where the application is booted.)
 *  - the disk check script, black-box through its own CLI with synthetic
 *    thresholds, paths and alert state files. Nothing here connects to a
 *    database, boots Laravel or sends an alert: --dry-run and an unreadable
 *    alert env keep every case credential-free, and the cooldown case writes
 *    its own state file in the temp directory.
 *
 * Like BackupRetentionTest, this is a Unit file: Pest.php does not bind it to
 * Tests\TestCase, so it needs no database and cannot contend for the shared
 * test MySQL.
 */
$runDisk = function (array $args, array $env = []): array {
    $script = dirname(__DIR__, 2).'/scripts/check-disk-usage.sh';

    $prefix = '';
    foreach ($env as $key => $value) {
        $prefix .= $key.'='.escapeshellarg((string) $value).' ';
    }

    $command = $prefix.'bash '.escapeshellarg($script);
    foreach ($args as $arg) {
        $command .= ' '.escapeshellarg($arg);
    }

    $output = [];
    $status = 0;
    exec($command.' 2>&1', $output, $status);

    return [$status, implode("\n", $output)];
};

$makeTempDir = function (): string {
    $dir = sys_get_temp_dir().'/crm-2aw-test-'.bin2hex(random_bytes(6));
    mkdir($dir, 0700, true);

    return $dir;
};

$removeTree = function (string $dir): void {
    foreach (glob($dir.'/*') ?: [] as $path) {
        is_dir($path) ? rmdir($path) : unlink($path);
    }
    if (is_dir($dir)) {
        rmdir($dir);
    }
};

it('passes below the threshold and reports the measured usage', function () use ($runDisk, $makeTempDir, $removeTree) {
    $dir = $makeTempDir();

    try {
        [$status, $output] = $runDisk(['--threshold', '100', '--path', $dir], [
            'DISK_ALERT_ENV' => '/nonexistent-crm-2aw-alert.env',
        ]);

        expect($status)->toBe(0)
            ->and($output)->toContain("disk: {$dir} is ")
            ->and($output)->toContain('threshold 100%')
            ->and($output)->not->toContain('DISK ALERT');
    } finally {
        $removeTree($dir);
    }
});

it('alerts at the threshold, exits 1, and sends nothing in dry-run', function () use ($runDisk, $makeTempDir, $removeTree) {
    $dir = $makeTempDir();
    $state = $dir.'/alert-state';

    try {
        [$status, $output] = $runDisk(['--threshold', '0', '--path', $dir, '--dry-run'], [
            'DISK_ALERT_ENV' => '/nonexistent-crm-2aw-alert.env',
            'DISK_ALERT_STATE_FILE' => $state,
        ]);

        expect($status)->toBe(1)
            ->and($output)->toContain('DISK ALERT:')
            ->and($output)->toContain('alert: dry-run, would send for')
            ->and(file_exists($state))->toBeFalse('a dry run must not write alert state');
    } finally {
        $removeTree($dir);
    }
});

it('suppresses a repeat alert inside the cooldown instead of storming the chat', function () use ($runDisk, $makeTempDir, $removeTree) {
    $dir = $makeTempDir();
    $state = $dir.'/alert-state';
    file_put_contents($state, time()." {$dir}\n");

    try {
        [$status, $output] = $runDisk(['--threshold', '0', '--path', $dir], [
            'DISK_ALERT_ENV' => '/nonexistent-crm-2aw-alert.env',
            'DISK_ALERT_STATE_FILE' => $state,
            'DISK_ALERT_COOLDOWN_SECONDS' => '86400',
        ]);

        expect($status)->toBe(1)
            ->and($output)->toContain('DISK ALERT:')
            ->and($output)->toContain('alert: suppressed for')
            ->and($output)->not->toContain('SKIPPED');
    } finally {
        $removeTree($dir);
    }
});

it('refuses a threshold it cannot interpret instead of guessing', function () use ($runDisk) {
    [$status, $output] = $runDisk(['--threshold', 'nearly-full']);

    expect($status)->toBe(2)
        ->and($output)->toContain('threshold must be an integer percent');
});

it('fails loudly for a path it cannot measure, never as a pass', function () use ($runDisk) {
    [$status, $output] = $runDisk(['--path', '/nonexistent-crm-2aw-path']);

    expect($status)->toBe(2)
        ->and($output)->toContain('cannot measure /nonexistent-crm-2aw-path');
});

it('keeps only the newest retention-many daily files when a new day starts', function () use ($makeTempDir, $removeTree) {
    $dir = $makeTempDir();
    $today = date('Y-m-d');

    // Twenty daily files already on disk and no file for today yet: the first
    // write of a new day is the handler's rotation point, and its retention
    // is a keep-newest-N rule -- with the config's 14, today's file plus the
    // thirteen before it stay and everything older is deleted. Files are
    // named by day, so at one file per day that is a 14-day retention; a day
    // with no log write at all produces no file to keep or delete.
    for ($daysAgo = 1; $daysAgo <= 20; $daysAgo++) {
        file_put_contents("{$dir}/laravel-".date('Y-m-d', strtotime("-{$daysAgo} days")).'.log', "day -{$daysAgo}\n");
    }

    try {
        $handler = new RotatingFileHandler("{$dir}/laravel.log", 14, Level::Debug, true, 0644, false);
        $logger = new Logger('crm-2aw-rotation', [$handler]);
        $logger->info('rotation run');
        $logger->close();

        $keptBoundary = "{$dir}/laravel-".date('Y-m-d', strtotime('-13 days')).'.log';
        $prunedBoundary = "{$dir}/laravel-".date('Y-m-d', strtotime('-14 days')).'.log';

        expect(file_exists("{$dir}/laravel-{$today}.log"))->toBeTrue('the first write of the day creates today\'s file')
            ->and(file_get_contents("{$dir}/laravel-{$today}.log"))->toContain('rotation run')
            ->and(file_exists($keptBoundary))->toBeTrue('the 14th-newest file stays')
            ->and(file_exists($prunedBoundary))->toBeFalse('the 15th-newest file is deleted')
            ->and(count(glob("{$dir}/laravel-*.log")))->toBe(14);
    } finally {
        $removeTree($dir);
    }
});
