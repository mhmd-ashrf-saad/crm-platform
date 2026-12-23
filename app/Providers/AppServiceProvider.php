<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // bootstrap/app.php's middleware closure runs before configuration is loaded.
        $adminPath = trim((string) config('app.admin_path', 'admin'), '/');

        ValidateCsrfToken::except([
            $adminPath.'/mail/inbound-parse',
            $adminPath.'/web-forms/forms/*',
        ]);

        RateLimiter::for('api-tokens', function (Request $request) {
            // Stateful session requests carry a TransientToken, which has no id.
            $token = $request->user()?->currentAccessToken();
            $tokenId = $token instanceof PersonalAccessToken ? $token->id : null;

            return Limit::perMinute(60)->by($tokenId ? 'token:'.$tokenId : 'ip:'.$request->ip());
        });
    }
}
