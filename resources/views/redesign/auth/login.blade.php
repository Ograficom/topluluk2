@extends('layouts.app')

@section('r6', '1')
@section('r6-duzen', 'tek')
@section('title', 'Giriş yap')

@section('content')
    <section class="kart giris-k">
        @include('auth._logo')
        <h1>Giriş yap</h1>
        <p class="alt-y">Topluluğa katılmak ve hesabına erişmek için giriş yap.</p>
        @include('auth._errors')
        <div style="height:8px"></div>
        @include('auth._social-buttons')
        <form action="{{ route('login.store') }}" method="POST">
            @csrf
            <label class="girdi">
                <x-redesign.icon name="user" />
                <input type="text" name="login_name" value="{{ old('login_name') }}" placeholder="Kullanıcı adı veya e-posta" aria-label="Kullanıcı adı veya e-posta" autocomplete="username" required autofocus>
            </label>
            <div style="height:10px"></div>
            @include('auth._password', ['name' => 'password', 'key' => 'login', 'placeholder' => 'Şifre'])
            <div class="sat">
                <label class="onay"><input type="checkbox" name="remember" value="1" @checked(old('remember'))><i class="kutucuk"><x-redesign.icon name="check" /></i><span>Beni hatırla</span></label>
                <a class="bag" href="{{ route('password.request') }}">Şifremi unuttum</a>
            </div>
            <div class="dug-sira" style="margin-top:20px"><button type="submit" class="mavi b tam">Giriş yap</button></div>
        </form>
        <div class="dip">Henüz hesabın yok mu? <a href="{{ route('register') }}">Ücretsiz kayıt ol</a></div>
    </section>
@endsection
