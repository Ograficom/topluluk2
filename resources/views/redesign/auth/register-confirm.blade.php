@extends('layouts.app')
@section('r6', '1')
@section('r6-duzen', 'tek')
@section('title', 'E-posta doğrulama')
@section('content')
    <form class="kart giris-k" action="{{ route('register.confirm.store') }}" method="POST">
        @csrf
        @include('auth._logo')
        <h1>E-posta adresini doğrula</h1>
        <p class="alt-y">{{ $email }} adresine gönderilen 6 haneli kodu gir. Kod 10 dakika geçerlidir.</p>
        @include('auth._errors')
        <label class="girdi">
            <x-redesign.icon name="mail" />
            <input name="verification_code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" placeholder="Doğrulama kodu" aria-label="Doğrulama kodu" required>
        </label>
        <div class="dug-sira" style="margin-top:20px"><button class="mavi b tam" type="submit">Doğrula ve hesap oluştur</button></div>
        <div class="dip"><a href="{{ route('register') }}">Yeni kod iste veya e-postayı değiştir</a></div>
    </form>
@endsection
