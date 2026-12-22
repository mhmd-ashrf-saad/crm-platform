<?php

namespace App\Http\Middleware;

use Illuminate\Session\Middleware\StartSession as BaseStartSession;

class StartSession extends BaseStartSession
{
    protected function saveSession($request)
    {
        // Read-only lookup searches must not age or overwrite the flash a redirect carries.
        $name = $request->route()?->getName();

        if (is_string($name) && str_ends_with($name, '.search')) {
            return;
        }

        parent::saveSession($request);
    }
}
