@extends('layouts.app')

@section('r6', '1')
@section('r6-duzen', 'tek')
@section('title', 'Yeni şifre belirle')

@section('content')
    <section class="kart giris-k">
        <div class="ikon-b"><x-redesign.icon name="lock-keyhole" /></div>
        <h1>Yeni şifre belirle</h1>
        <p class="alt-y">En az 12 karakterlik yeni bir şifre seç.</p>
        @include('auth._errors')
        <form action="{{ route('password.update') }}" method="POST" style="margin-top:20px">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label class="girdi"><x-redesign.icon name="mail" /><input type="email" name="email" value="{{ old('email', $email) }}" placeholder="E-posta adresin" aria-label="E-posta adresin" autocomplete="email" required></label>
            <div style="height:10px"></div>
            @include('auth._password', ['name' => 'password', 'key' => 'reset-pass1', 'placeholder' => 'Yeni şifre (en az 12 karakter)', 'autocomplete' => 'new-password', 'minlength' => 12])
            <div style="height:10px"></div>
            @include('auth._password', ['name' => 'password_confirmation', 'key' => 'reset-pass2', 'placeholder' => 'Yeni şifreyi tekrar gir', 'autocomplete' => 'new-password', 'minlength' => 12])
            <div class="dug-sira" style="margin-top:16px"><button class="mavi b tam" type="submit">Şifreyi güncelle</button></div>
        </form>
    </section>
@endsection
