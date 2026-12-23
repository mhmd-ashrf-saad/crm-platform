<?php

use App\Exceptions\UnhealthyDependency;
use App\Http\Controllers\HealthController;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Sentry\Laravel\Integration;
use Webkul\Installer\Http\Middleware\CanInstall;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function () {
            // Registered after the framework's /up, which a same-URI route replaces; it replays DiagnosingHealth.
            Route::get('/up', HealthController::class);
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(CanInstall::class);

        // Lookup search XHRs share the admin session; keep them from ageing the redirect's flash.
        $middleware->web(replace: [
            StartSession::class => App\Http\Middleware\StartSession::class,
        ]);

        // Loopback/private peers only: public clients never sit in these ranges, and deployment publishes the app on loopback alone.
        $middleware->trustProxies(at: ['127.0.0.0/8', '::1', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', 'fc00::/7'], headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

        $middleware->encryptCookies(except: [
            'dark_mode',
            'sidebar_collapsed',
        ]);

        /**
         * The admin path is configurable, so these exemptions have to follow it. Hard
         * coding "admin/" left the inbound parse webhook and the web form endpoint
         * behind CSRF on any installation that sets APP_ADMIN_PATH, where they answer
         * 419 instead of working.
         */
        $adminPath = trim(env('APP_ADMIN_PATH', 'admin'), '/');

        // One-click unsubscribe is HMAC-authenticated; mail clients POST it with no session/CSRF token.
        $middleware->validateCsrfTokens(except: [
            $adminPath.'/mail/inbound-parse',
            $adminPath.'/web-forms/forms/*',
            'marketing/unsubscribe/*',
        ]);

        $middleware->api(prepend: [
            EnsureFrontendRequestsAreStateful::class,
        ]);

        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);

        // Non-JSON API requests must not be sent through the default route('login') redirect.
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('api/*') ? null : route('admin.session.create')
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // v4 drops the SDK's own listeners and leaves unhandled exceptions to the
        // framework; without this line nothing an HTTP request throws reaches Sentry.
        Integration::handles($exceptions);

        // An unhealthy dependency is an ops signal Kuma already pages for, not a defect to fix.
        $exceptions->dontReport(UnhealthyDependency::class);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->expectsJson() || $request->is('api/*')
        );
    })->create();
