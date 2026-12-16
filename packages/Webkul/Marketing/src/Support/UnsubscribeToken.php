<?php

namespace Webkul\Marketing\Support;

class UnsubscribeToken
{
    public static function generate(string $email): string
    {
        $email = self::normalize($email);
        $encoded = rtrim(strtr(base64_encode($email), '+/', '-_'), '=');

        return $encoded.'.'.hash_hmac('sha256', $email, (string) config('app.key'));
    }

    public static function verify(string $token): ?string
    {
        $parts = explode('.', $token, 2);

        if (count($parts) !== 2) {
            return null;
        }

        $email = base64_decode(strtr($parts[0], '-_', '+/'), true);

        if ($email === false) {
            return null;
        }

        $email = self::normalize($email);
        $expected = hash_hmac('sha256', $email, (string) config('app.key'));

        return hash_equals($expected, $parts[1]) ? $email : null;
    }

    protected static function normalize(string $email): string
    {
        return strtolower(trim($email));
    }
}
