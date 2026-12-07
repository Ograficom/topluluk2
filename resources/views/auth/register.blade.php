@extends('layouts.app')

@section('title', 'Hesap oluştur')

@section('content')
    <form class="card card-body" action="{{ route('register.store') }}" method="POST">
        @csrf
        <header>
            <h1>Hesap oluştur</h1>
            <p>OgraFi topluluğuna katıl ve tüm özelliklere eriş. Kayıt sırasında sorun yaşarsan <a href="{{ route('contacts') }}" class="link">destek ekibine</a> ulaş.</p>
        </header>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <ul class="signup__list">
            <li>
                <input type="email" name="email" id="signup-email" value="{{ old('email') }}" placeholder="E-posta" aria-label="E-posta" autocomplete="email" required>
            </li>
            <li class="view-pass">
                <input type="password" name="password" id="signup-password" placeholder="Şifre (en az 12 karakter)" aria-label="Şifre" autocomplete="new-password" minlength="12" data-pass-form="signup-pass1" required>
                <button type="button" class="view-pass-btn" data-pass-btn="signup-pass1" aria-label="Şifreyi göster" title="Şifreyi göster" aria-pressed="false"></button>
            </li>
            <li class="view-pass">
                <input type="password" name="password_confirmation" id="signup-password-confirm" placeholder="Şifreyi tekrar gir" aria-label="Şifreyi tekrar gir" autocomplete="new-password" minlength="12" data-pass-form="signup-pass2" required>
                <button type="button" class="view-pass-btn" data-pass-btn="signup-pass2" aria-label="Şifreyi göster" title="Şifreyi göster" aria-pressed="false"></button>
            </li>
            <li>
                <div class="checkbox">
                    <label class="form-check-label" for="signup-rules">
                        <input class="form-check-input" type="checkbox" id="signup-rules" name="agree_rules" value="1" @checked(old('agree_rules')) required>
                        <span>Site kurallarını kabul ediyorum</span>
                    </label>
                </div>
            </li>
            <li>
                @include('auth._registration-protection')
                <button class="btn btn-primary" type="submit">Doğrulama kodu gönder</button>
            </li>
        </ul>
    </form>
@endsection
