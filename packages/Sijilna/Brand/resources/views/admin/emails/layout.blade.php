<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html
    xmlns="http://www.w3.org/1999/xhtml"
    lang="{{ app()->getLocale() }}"
    dir="{{ in_array(app()->getLocale(), ['fa', 'ar']) ? 'rtl' : 'ltr' }}"
>
    <head>
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    </head>

    {{-- Blueprint E.5: mail clients support no custom properties, display-p3 or grid, so the brand ink is baked as literal hex values here rather than var(--t-*). --}}
    <body style="font-family: -apple-system, 'Segoe UI', Roboto, Arial, 'Noto Sans', 'Noto Naskh Arabic', Tahoma, sans-serif;">
        <div style="max-width: 640px; margin-left: auto; margin-right: auto;">
            <div style="padding: 30px;">
                <!-- Email Header -->
                <div style="margin-bottom: 45px;">
                    <a href="{{ config('app.url') }}">
                        {{--
                            A white-labelled instance (crm-xj8) shows its own configured
                            logo from the public disk; an unconfigured instance keeps the
                            served house wordmark. Either way the address stays absolute:
                            a mail client has no served origin to resolve a path against.
                        --}}
                        <img
                            src="{{ config('sijilna.logo_custom') ? \Illuminate\Support\Facades\Storage::disk('public')->url(config('sijilna.logo_path')) : route('sijilna.asset', ['file' => app()->getLocale() === 'ar' ? 'sijilna-wordmark-ar.svg' : 'sijilna-wordmark.svg']) }}"
                            alt="{{ config('app.name') }}"
                            style="height: 40px; width: 110px;"
                        />
                    </a>

                    <!-- Approved tagline: login screen and mail chrome only (operator decision 11) -->
                    <p style="font-size: 14px;color: #5A6472;line-height: 22px;margin-top: 12px;">
                        {{ app()->getLocale() === 'ar' ? config('sijilna.tagline.ar') : config('sijilna.tagline.en') }}
                    </p>
                </div>

                <!-- Email Content -->
                {{ $slot }}

                <!-- Email Footer -->
                <p style="font-size: 16px;color: #12263A;line-height: 24px;">
                    @lang('admin::app.emails.common.cheers', ['app_name' => config('app.name')])
                </p>
            </div>
        </div>
    </body>
</html>
