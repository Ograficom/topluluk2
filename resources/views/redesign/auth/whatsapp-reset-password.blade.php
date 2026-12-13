@extends('layouts.app')

@section('r6', '1')
@section('r6-duzen', 'tek')
@section('title', 'Yeni şifre belirle')

@section('content')
    <section class="kart giris-k">
        <div class="ikon-b"><x-redesign.icon name="lock-keyhole" /></div>
        <h1>Kodu gir</h1>
        <p class="alt-y">{{ $maskedPhone }} numarasına WhatsApp ile gelen 6 haneli kodu ve yeni şifreni yaz. Kod 10 dakika geçerli.</p>
        @include('auth._errors')
        <form action="{{ route('password.whatsapp.reset') }}" method="POST" style="margin-top:20px">
            @csrf
            <label class="girdi"><x-redesign.icon name="hash" /><input type="text" name="code" placeholder="6 haneli kod" aria-label="WhatsApp kodu" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9 ]*" maxlength="12" required autofocus></label>
            <div style="height:10px"></div>
            @include('auth._password', ['name' => 'password', 'key' => 'wa-reset-pass1', 'placeholder' => 'Yeni şifre (en az 12 karakter)', 'autocomplete' => 'new-password', 'minlength' => 12])
            <div style="height:10px"></div>
            @include('auth._password', ['name' => 'password_confirmation', 'key' => 'wa-reset-pass2', 'placeholder' => 'Yeni şifreyi tekrar gir', 'autocomplete' => 'new-password', 'minlength' => 12])
            <div class="dug-sira" style="margin-top:16px"><button class="mavi b tam" type="submit">Şifreyi güncelle</button></div>
        </form>
        <div class="dip"><a href="{{ route('password.whatsapp.request') }}">Yeni kod iste</a> · <a href="{{ route('login') }}">Giriş sayfasına dön</a></div>
    </section>
@endsection
