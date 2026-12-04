@extends('layouts.app')

@section('r6', '1')
@section('r6-duzen', 'tek')
@section('title', 'Giriş yap')

@section('content')
    <section class="kart giris-k">
        @include('auth._logo')

    @if (!empty($accountLogin) && auth()->check())
        <section class="ografi-account-picker" aria-label="Hesaplarım">
            <h2>Hesaplarım</h2>
            <p>Bir profil seç veya başka bir hesapla giriş yap.</p>
            <div class="ografi-account-grid">
                <a class="ografi-account-tile" href="{{ route('posts.index') }}">
                    <img src="{{ auth()->user()->avatarUrl() }}" alt="">
                    <b>{{ auth()->user()->displayName() }}</b>
                    <small>Aktif hesap</small>
                </a>
                <button class="ografi-account-tile" type="button" onclick="document.getElementById('ografiAccountForm').scrollIntoView({block:'center',behavior:'smooth'});document.getElementById('ografiAccountForm').querySelector('[name=login_name]').focus();">
                    <span class="ografi-account-plus" aria-hidden="true">+</span>
                    <b>Hesap ekle</b>
                    <small>Başka hesapla giriş</small>
                </button>
            </div>
        </section>
        <style>
            .ografi-account-picker{text-align:left;margin:0 0 24px;padding:0}
            .ografi-account-picker h2{font-size:23px;margin:0 0 6px}
            .ografi-account-picker p{font-size:14px;color:var(--muted,#777);margin:0 0 16px}
            .ografi-account-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
            .ografi-account-tile{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;padding:18px 8px;border:1px solid var(--line,#ddd);border-radius:16px;background:var(--card,#fff);color:inherit;text-align:center;text-decoration:none;cursor:pointer;min-width:0}
            .ografi-account-tile:hover{border-color:var(--accent,#0866ff);background:var(--chip,#f5f5f5)}
            .ografi-account-tile img,.ografi-account-plus{width:64px;height:64px;border-radius:50%;object-fit:cover}
            .ografi-account-plus{display:grid;place-items:center;font-size:36px;background:var(--chip,#eee);color:var(--accent,#0866ff)}
            .ografi-account-tile b{font-size:14px;max-width:100%;overflow-wrap:anywhere}
            .ografi-account-tile small{font-size:12px;color:var(--muted,#777)}
            html[data-theme=dark] .ografi-account-tile{background:var(--card,#202124)}
        </style>
    @endif

        <h1>Giriş yap</h1>
        <p class="alt-y">Topluluğa katılmak ve hesabına erişmek için giriş yap.</p>
        @include('auth._errors')
        <div style="height:8px"></div>
        @unless (!empty($accountLogin))
            @include('auth._social-buttons')
        @endunless
        <form id="ografiAccountForm" action="{{ route(!empty($accountLogin) ? 'accounts.signin' : 'login.store') }}" method="POST">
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
