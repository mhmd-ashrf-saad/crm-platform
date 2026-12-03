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

    const PRIVATE_RANGES = [
        ['10.0.0.0', 8],
        ['172.16.0.0', 12],
        ['192.168.0.0', 16],
    ];

    // Only the socket peer counts: a forwarded header would let the caller choose its own address.
    public static function isFromHost(Request $request): bool
    {
        foreach (self::FORWARDED_HEADERS as $header) {
            if ($request->headers->has($header)) {
                return false;
            }
        }

        return self::isLocalPeer((string) $request->server->get('REMOTE_ADDR', ''));
    }

    public static function isLocalPeer(string $ip): bool
    {
        $ip = strtolower(trim($ip));

        if (str_starts_with($ip, '::ffff:')) {
            $ip = substr($ip, 7);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return self::isLocalIpv4($ip);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            // ::1 loopback; fc00::/7 unique-local means the first byte is fc or fd.
            return $ip === '::1' || in_array(substr(bin2hex(inet_pton($ip)), 0, 2), ['fc', 'fd'], true);
        }

        return false;
    }

    private static function isLocalIpv4(string $ip): bool
    {
        if (str_starts_with($ip, '127.')) {
            return true;
        }

        $address = ip2long($ip);

        foreach (self::PRIVATE_RANGES as [$network, $bits]) {
            $mask = ~((1 << (32 - $bits)) - 1);

            if (($address & $mask) === (ip2long($network) & $mask)) {
                return true;
            }
        }

        return false;
    }
}
