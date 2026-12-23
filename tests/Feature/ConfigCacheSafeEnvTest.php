<?php

use App\Providers\AppServiceProvider;
use App\Providers\BrandingServiceProvider;
use Database\Seeders\Demo\DemoCredentials;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\URL;
use Webkul\Installer\Console\Commands\Installer;

function configCacheEnvCalls(string $path): array
{
    $tokens = token_get_all((string) file_get_contents($path));
    $calls = [];

    foreach ($tokens as $index => $token) {
        if (! is_array($token) || $token[0] !== T_STRING || $token[1] !== 'env') {
            continue;
        }

        $previous = $tokens[$index - 1] ?? null;
        $previous = is_array($previous) && in_array($previous[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)
            ? null
            : $previous;

        if ($previous === '->' || $previous === '::') {
            continue;
        }

        $next = $index + 1;

        while (isset($tokens[$next]) && is_array($tokens[$next]) && in_array($tokens[$next][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
            $next++;
        }

        if (($tokens[$next] ?? null) === '(') {
            $calls[] = $token[2];
        }
    }

    return $calls;
}

it('reads the force-https toggle from configuration', function () {
    config(['sijilna.force_https' => 'true']);

    $provider = new BrandingServiceProvider($this->app);
    $method = new ReflectionMethod($provider, 'forceHttpsScheme');
    $method->invoke($provider);

    expect(URL::to('/admin/login'))->toBe('https://localhost/admin/login');
});

it('leaves generated URLs on http when the configured flag is off', function () {
    config(['sijilna.force_https' => false]);

    $provider = new BrandingServiceProvider($this->app);
    $method = new ReflectionMethod($provider, 'forceHttpsScheme');
    $method->invoke($provider);

    expect(URL::to('/admin/login'))->toBe('http://localhost/admin/login');
});

it('resolves installer prompt defaults from configuration', function () {
    config([
        'sijilna.installer.app_name' => 'Cached CRM',
        'sijilna.installer.app_url' => 'https://cached.example',
        'sijilna.installer.locale' => 'en',
        'sijilna.installer.currency' => 'USD',
        'sijilna.installer.db.host' => 'db.internal',
        'sijilna.installer.db.port' => '3307',
        'sijilna.installer.db.database' => 'cached_db',
        'sijilna.installer.db.prefix' => 'crm_',
        'sijilna.installer.db.username' => 'cached_user',
    ]);

    $method = new ReflectionMethod(Installer::class, 'promptDefaults');

    expect($method->invoke(new Installer))->toBe([
        'APP_NAME' => 'Cached CRM',
        'APP_URL' => 'https://cached.example',
        'APP_LOCALE' => 'en',
        'APP_CURRENCY' => 'USD',
        'DB_HOST' => 'db.internal',
        'DB_PORT' => '3307',
        'DB_DATABASE' => 'cached_db',
        'DB_PREFIX' => 'crm_',
        'DB_USERNAME' => 'cached_user',
    ]);
});

it('exempts the configured admin path from CSRF validation', function () {
    config(['app.admin_path' => 'backoffice']);

    (new AppServiceProvider($this->app))->boot();

    expect(app(ValidateCsrfToken::class)->getExcludedPaths())
        ->toContain('backoffice/mail/inbound-parse')
        ->toContain('backoffice/web-forms/forms/*');
});

it('reads the demo credentials path override from configuration', function () {
    config(['sijilna.demo_credentials_path' => '/var/tmp/pi-scratch/example/credentials.txt']);

    expect(DemoCredentials::path('sijilna', storage_path('unused')))
        ->toBe('/var/tmp/pi-scratch/example/credentials.txt');
});

it('keeps runtime env calls out of bootstrap, branding, installer and demo credentials', function () {
    foreach ([
        'bootstrap/app.php',
        'app/Providers/AppServiceProvider.php',
        'app/Providers/BrandingServiceProvider.php',
        'packages/Webkul/Installer/src/Console/Commands/Installer.php',
        'database/seeders/Demo/DemoCredentials.php',
    ] as $path) {
        expect(configCacheEnvCalls(base_path($path)))->toBe([], $path.' still calls env() at runtime');
    }
});
