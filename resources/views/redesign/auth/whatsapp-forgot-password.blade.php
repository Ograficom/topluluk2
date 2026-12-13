@extends('layouts.app')

@section('r6', '1')
@section('r6-duzen', 'tek')
@section('title', 'WhatsApp ile şifre sıfırlama')

@section('content')
    <section class="kart giris-k">
        <div class="ikon-b"><x-redesign.icon name="message-circle" /></div>
        <h1>WhatsApp ile sıfırla</h1>
        <p class="alt-y">Hesabında doğruladığın cep telefonuna WhatsApp ile 6 haneli kod gönderelim.</p>
        @include('auth._errors')
        <form action="{{ route('password.whatsapp.send') }}" method="POST" style="margin-top:20px">
            @csrf
            <label class="girdi"><x-redesign.icon name="smartphone" /><input type="tel" name="phone" value="{{ old('phone') }}" placeholder="0532 123 45 67" aria-label="Cep telefonu numaran" autocomplete="tel" inputmode="tel" maxlength="25" required autofocus></label>
            <div class="dug-sira" style="margin-top:16px"><button class="mavi b tam" type="submit">WhatsApp ile kod gönder</button></div>
        </form>
        <div class="dip"><a href="{{ route('password.request') }}">E-posta ile sıfırla</a> · <a href="{{ route('login') }}">Giriş sayfasına dön</a></div>
    </section>
@endsection
