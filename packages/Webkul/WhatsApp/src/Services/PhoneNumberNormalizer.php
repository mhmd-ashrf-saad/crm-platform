<?php

namespace Webkul\WhatsApp\Services;

class PhoneNumberNormalizer
{
    /**
     * Reduce a phone number to the digits-only international form Meta uses as
     * wa_id, so a stored number and an inbound wa_id can be compared exactly.
     *
     * A leading trunk zero means national format, which is only readable against
     * a country code: the configured default country supplies it, and because
     * both sides pass through here the comparison stays exact on the normalized
     * form rather than fuzzy.
     */
    public function normalize(?string $number): ?string
    {
        if ($number === null || trim($number) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $number);

        if ($digits === '' || $digits === null) {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            $countryCode = (string) (config('whatsapp.default_country_code') ?: '20');

            $digits = $countryCode.substr($digits, 1);
        }

        return $digits === '' ? null : $digits;
    }
}
