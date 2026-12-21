<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — سجلنا Sijilna</title>
    <meta name="description" content="سجلنا نظام إدارة عملاء ومبيعات تستضيفه بنفسك: فرص على مسار بيع، وعروض أسعار PDF بالعربية، ومتابعة لكل مكالمة واجتماع.">
    <link rel="icon" type="image/svg+xml" href="{{ route('sijilna.asset', 'sijilna-mark-favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('sijilna-ui/build/marketing.css') }}" />
</head>
<body class="t-site">
    <header class="site">
        <div class="wrap">
            <a class="brand-name" href="{{ route('marketing.home') }}">سجلنا <span dir="ltr">Sijilna</span></a>
            <nav class="site" aria-label="التنقل الرئيسي">
                <a href="{{ route('marketing.home') }}">الرئيسية</a>
                <a href="{{ route('marketing.offer') }}">العرض والباقات</a>
                <a href="{{ route('marketing.contact') }}">تواصل معنا</a>
                <a href="{{ route('admin.session.create') }}">تسجيل الدخول</a>
                @isset($demoUrl)
                    @if ($demoUrl)
                        <a href="{{ $demoUrl }}" rel="noopener">النسخة التجريبية</a>
                    @endif
                @endisset
            </nav>
        </div>
    </header>

    <main class="wrap">
        @yield('content')
    </main>

    <footer class="site">
        <div class="wrap">
            <p>سجلنا نظام إدارة عملاء ومبيعات يُستضاف على خادم العميل. البيانات ملك صاحبها وتبقى على خادمه.</p>
            {{-- No upstream credit on public surfaces; MIT attribution stays in LICENSE and THIRD-PARTY-NOTICES.md. --}}
        </div>
    </footer>
</body>
</html>
