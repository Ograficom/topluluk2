@extends('layouts.app')

@section('r6', '1')
@section('r6-duzen', 'tek')
@section('title', 'Şifre sıfırlama')

@section('content')
    <section class="kart giris-k">
        <div class="ikon-b"><x-redesign.icon name="key-round" /></div>
        <h1>Şifremi unuttum</h1>
        <p class="alt-y">Hesabına bağlı e-posta adresine sıfırlama bağlantısı gönderelim.</p>
        @include('auth._errors')
        <div style="height:16px"></div>
        @include('auth._social-buttons')
        <form action="{{ route('password.email') }}" method="POST">
            @csrf
            <label class="girdi"><x-redesign.icon name="mail" /><input type="email" name="email" value="{{ old('email') }}" placeholder="E-posta adresin" aria-label="E-posta adresin" autocomplete="email" required autofocus></label>
            <div class="dug-sira" style="margin-top:16px"><button class="mavi b tam" type="submit">Sıfırlama bağlantısı gönder</button></div>
        </form>
        @if (\App\Models\WhatsAppOtpSetting::current()->passwordResetAvailable())
            <div class="dug-sira" style="margin-top:10px"><a class="gri b tam" href="{{ route('password.whatsapp.request') }}"><x-redesign.icon name="message-circle" /> WhatsApp ile kod al</a></div>
        @endif
        <div class="dip"><a href="{{ route('login') }}">Giriş sayfasına dön</a></div>
    </section>
@endsection
