@extends('layouts.app')

@section('r6', '1')
@section('r6-duzen', 'tek')
@section('title', 'Hesap oluştur')

@section('content')
    <form class="kart giris-k" action="{{ route('register.store') }}" method="POST">
        @csrf
        @include('auth._logo')
        <h1>Hesap oluştur</h1>
        <p class="alt-y">{{ \App\Models\SiteSetting::current()?->brand_name ?? 'OgraFi' }} topluluğuna katıl ve tüm özelliklere eriş. Kayıt sırasında sorun yaşarsan <a href="{{ route('contacts') }}">destek ekibine</a> ulaş.</p>
        @include('auth._errors')
        <div style="height:8px"></div>
        @include('auth._social-buttons')
        <label class="girdi">
            <x-redesign.icon name="mail" />
            <input type="email" name="email" id="signup-email" value="{{ old('email') }}" placeholder="E-posta" aria-label="E-posta" autocomplete="email" required>
        </label>
        <div style="height:10px"></div>
        @include('auth._password', ['name' => 'password', 'id' => 'signup-password', 'key' => 'signup-pass1', 'placeholder' => 'Şifre (en az 12 karakter)', 'autocomplete' => 'new-password', 'minlength' => 12])
        <div style="height:10px"></div>
        @include('auth._password', ['name' => 'password_confirmation', 'id' => 'signup-password-confirm', 'key' => 'signup-pass2', 'placeholder' => 'Şifreyi tekrar gir', 'autocomplete' => 'new-password', 'minlength' => 12])
        <div class="sat">
            <label class="onay" for="signup-rules"><input type="checkbox" id="signup-rules" name="agree_rules" value="1" @checked(old('agree_rules')) required><i class="kutucuk"><x-redesign.icon name="check" /></i><span><a href="{{ route('pages.show', 'rules') }}" target="_blank">Site kurallarını</a> kabul ediyorum</span></label>
        </div>
        @include('auth._registration-protection')
        <div class="dug-sira" style="margin-top:20px"><button class="mavi b tam" type="submit">Doğrulama kodu gönder</button></div>
        <div class="dip">Zaten hesabın var mı? <a href="{{ route('login') }}">Giriş yap</a></div>
    </form>
@endsection
