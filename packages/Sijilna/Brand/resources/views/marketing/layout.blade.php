<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — سجلنا Sijilna</title>
    <meta name="description" content="سجلنا نظام إدارة عملاء ومبيعات تستضيفه بنفسك: فرص على مسار بيع، وعروض أسعار PDF بالعربية، ومتابعة لكل مكالمة واجتماع.">
    <link rel="icon" type="image/svg+xml" href="{{ route('sijilna.asset', 'sijilna-mark-favicon.svg') }}">
    <style>
        :root {
            --paper: #FAF7F1;
            --ink: #12263A;
            --blue: #0B3C5D;
            --green: #1B6E5A;
            --ochre: #B07D2B;
            --secondary: #5A6472;
            --line: #D9D2C4;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--paper);
            color: var(--ink);
            font-family: "IBM Plex Sans Arabic", "Segoe UI", Tahoma, sans-serif;
            font-size: 17px;
            font-weight: 500;
            line-height: 1.9;
        }
        .wrap { max-width: 1080px; margin: 0 auto; padding: 0 20px; }
        header.site {
            border-bottom: 3px solid var(--ochre);
            background: #FFFFFF;
        }
        header.site .wrap {
            display: flex; align-items: center; gap: 24px; flex-wrap: wrap;
            padding-top: 14px; padding-bottom: 14px;
        }
        .brand-name { font-size: 22px; font-weight: 700; color: var(--blue); text-decoration: none; }
        nav.site a { color: var(--blue); text-decoration: none; margin-inline-start: 18px; font-weight: 600; }
        nav.site a:hover, nav.site a:focus { text-decoration: underline; }
        h1 { color: var(--blue); font-size: 34px; line-height: 1.5; margin: 36px 0 8px; }
        h2 { color: var(--blue); font-size: 24px; margin: 40px 0 10px; }
        .tagline { font-size: 20px; color: var(--secondary); margin: 0 0 24px; }
        .cta { display: flex; gap: 14px; flex-wrap: wrap; margin: 22px 0; }
        .cta a {
            display: inline-block; padding: 10px 22px; border-radius: 6px;
            text-decoration: none; font-weight: 700;
        }
        .cta .primary { background: var(--blue); color: #FFFFFF; }
        .cta .secondary { border: 2px solid var(--blue); color: var(--blue); background: #FFFFFF; }
        figure.shot { margin: 18px 0 28px; }
        figure.shot img {
            width: 100%; height: auto; display: block;
            border: 1px solid var(--line); border-radius: 8px; background: #FFFFFF;
        }
        figure.shot figcaption { color: var(--secondary); font-size: 16px; margin-top: 8px; }
        table.prices { border-collapse: collapse; width: 100%; background: #FFFFFF; }
        table.prices th, table.prices td {
            border: 1px solid var(--line); padding: 10px 14px; text-align: right;
        }
        table.prices th { background: var(--blue); color: #FFFFFF; }
        form.contact { background: #FFFFFF; border: 1px solid var(--line); border-radius: 8px; padding: 22px; max-width: 640px; }
        form.contact label { display: block; font-weight: 700; color: var(--blue); margin-top: 14px; }
        form.contact input, form.contact textarea {
            width: 100%; padding: 10px; margin-top: 4px;
            border: 1px solid var(--line); border-radius: 6px;
            font: inherit; background: var(--paper); color: var(--ink);
        }
        form.contact button {
            margin-top: 20px; padding: 10px 26px; border: 0; border-radius: 6px;
            background: var(--blue); color: #FFFFFF; font: inherit; font-weight: 700; cursor: pointer;
        }
        .notice-ok { background: #FFFFFF; border-right: 6px solid var(--green); padding: 12px 16px; margin: 20px 0; }
        .notice-err { background: #FFFFFF; border-right: 6px solid #B3261E; padding: 12px 16px; margin: 20px 0; }
        .field-error { color: #B3261E; font-size: 16px; }
        .honeypot { position: absolute; left: -9999px; height: 1px; width: 1px; overflow: hidden; }
        footer.site {
            border-top: 3px solid var(--ochre); background: #FFFFFF;
            margin-top: 56px; padding: 22px 0 30px; color: var(--secondary); font-size: 16px;
        }
        footer.site a { color: var(--blue); }
        ul.feats li { margin: 6px 0; }
    </style>
</head>
<body>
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
            <p>
                بُني <span dir="ltr">Sijilna</span> على مشروع
                <a href="https://github.com/krayin/laravel-crm" rel="noopener">Krayin CRM</a>
                المفتوح المصدر، وهو عمل مشتق منه يُوزَّع بموجب
                <a href="https://opensource.org/license/mit" rel="noopener">رخصة MIT</a>
                (&copy; Webkul Software). سجلنا منتج مستقل، ولا يرتبط بـ Webkul أو يمثّله.
            </p>
        </div>
    </footer>
</body>
</html>
