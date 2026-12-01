<?php

namespace App\Support\Health;

use Illuminate\Http\Request;

class LocalProbe
{
    const FORWARDED_HEADERS = [
        'X-Forwarded-For',
        'CF-Connecting-IP',
        'X-Real-IP',
        'Forwarded',
    ];

    // The peer address alone proves nothing: this app trusts no proxy, so tunnel traffic presents as loopback or docker-private.
    public static function isFromHost(Request $request): bool
    {
        foreach (self::FORWARDED_HEADERS as $header) {
            if ($request->headers->has($header)) {
                return false;
            }
        }

        $ip = (string) $request->ip();

        return $ip === '::1' || str_starts_with($ip, '127.');
    }
}
