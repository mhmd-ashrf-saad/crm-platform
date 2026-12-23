<?php

namespace Webkul\Admin\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class EnsureApiUserActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user?->currentAccessToken() instanceof PersonalAccessToken) {
            abort(401, 'Unauthenticated.');
        }

        if (! $user->status) {
            abort(403, 'This action is unauthorized.');
        }

        return $next($request);
    }
}
