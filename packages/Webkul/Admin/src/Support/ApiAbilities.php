<?php

namespace Webkul\Admin\Support;

class ApiAbilities
{
    public const USER_READ = 'user.read';

    public const LEADS_READ = 'leads.read';

    public static function definitions(): array
    {
        return [
            self::USER_READ => 'admin::app.settings.api_tokens.abilities.user-read',
            self::LEADS_READ => 'admin::app.settings.api_tokens.abilities.leads-read',
        ];
    }

    public static function names(): array
    {
        return array_keys(self::definitions());
    }

    public static function labels(): array
    {
        return array_map(fn (string $key) => trans($key), self::definitions());
    }

    public static function expiryDays(): array
    {
        return [30, 90, 365];
    }
}
