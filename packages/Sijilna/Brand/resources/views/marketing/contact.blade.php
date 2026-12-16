@extends('marketing::layout')

@section('title', 'تواصل معنا')

@section('content')
    <h1>تواصل معنا</h1>
    <p>
        اكتب لنا سؤالك عن سجلنا أو عن التركيب والتجربة، وتصل رسالتك إلى فريق
        المبيعات كفرصة جديدة في النظام، فنرد على بريدك الإلكتروني.
    </p>

    @if (session('marketing_sent'))
        <p class="notice-ok">وصلتنا رسالتك. شكراً لتواصلك، وسنرد على بريدك الإلكتروني قريباً.</p>
    @endif

    @if (session('marketing_error'))
        <p class="notice-err">{{ session('marketing_error') }}</p>
    @endif

    <form class="contact" method="POST" action="{{ route('marketing.contact.store') }}">
        @csrf

        <label for="name">الاسم *</label>
        <input id="name" name="name" type="text" required maxlength="255" value="{{ old('name') }}">
        @error('name') <p class="field-error">{{ $message }}</p> @enderror

        <label for="email">البريد الإلكتروني *</label>
        <input id="email" name="email" type="email" required maxlength="255" value="{{ old('email') }}" dir="ltr">
        @error('email') <p class="field-error">{{ $message }}</p> @enderror

        <label for="phone">رقم الهاتف</label>
        <input id="phone" name="phone" type="tel" maxlength="32" value="{{ old('phone') }}" dir="ltr">
        @error('phone') <p class="field-error">{{ $message }}</p> @enderror

        <label for="company">الشركة</label>
        <input id="company" name="company" type="text" maxlength="255" value="{{ old('company') }}">
        @error('company') <p class="field-error">{{ $message }}</p> @enderror

        <label for="message">رسالتك *</label>
        <textarea id="message" name="message" rows="6" required maxlength="5000">{{ old('message') }}</textarea>
        @error('message') <p class="field-error">{{ $message }}</p> @enderror

        {{-- Honeypot: people never see or fill this field. --}}
        <div class="honeypot" aria-hidden="true">
            <label>اترك هذا الحقل فارغاً <input name="website" type="text" tabindex="-1" autocomplete="off"></label>
        </div>

        <button type="submit">إرسال الرسالة</button>
    </form>
@endsection
