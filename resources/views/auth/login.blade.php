@extends('layouts.app')

@section('title', !empty($accountLogin) ? 'Çoklu hesap girişi' : 'Giriş yap')

@section('content')
    <section class="card card-body">
        <div class="modal-body signin">

    @if (!empty($accountLogin) && auth()->check())
        @if (($savedProfiles ?? collect([auth()->user()]))->count() > 1)
        <section class="ografi-account-picker" aria-label="Hesaplarım">
            <h2>Hesaplarım</h2>
            <p>Bir profil seç veya başka bir hesapla giriş yap.</p>
            <div class="ografi-account-grid">
                @foreach ($savedProfiles ?? collect([auth()->user()]) as $profile)
                    <div class="ografi-account-wrap">
                        <form method="POST" action="{{ route('accounts.switch') }}">
                            @csrf
                            <input type="hidden" name="account_id" value="{{ $profile->id }}">
                            <button class="ografi-account-tile" type="submit">
                                <img src="{{ $profile->avatarUrl() }}" alt="">
                                <b>{{ '@'.($profile->username ?: 'id'.$profile->id) }}</b>
                                <small>{{ $profile->id === auth()->id() ? 'Aktif hesap' : 'Hesaba geç' }}</small>
                            </button>
                        </form>
                        @if ($profile->id !== auth()->id())
                            <form method="POST" action="{{ route('accounts.remove') }}" class="ografi-account-remove">
                                @csrf
                                <input type="hidden" name="account_id" value="{{ $profile->id }}">
                                <button type="submit" aria-label="Hesabı kaldır" title="Hesabı kaldır"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                            </form>
                        @endif
                    </div>
                @endforeach
                @if (($savedProfiles ?? collect([auth()->user()]))->count() < 2)
                <button class="ografi-account-tile" type="button" onclick="document.getElementById('ografiAccountForm').scrollIntoView({block:'center',behavior:'smooth'});document.getElementById('ografiAccountForm').querySelector('[name=login_name]').focus();">
                    <span class="ografi-account-plus" aria-hidden="true">+</span>
                    <b>Hesap ekle</b>
                    <small>Başka hesapla giriş</small>
                </button>
                @endif
            </div>
        </section>
        @endif
        <style>
            .ografi-account-wrap{position:relative;min-width:0}
            .ografi-account-wrap form{margin:0}
            .ografi-account-wrap .ografi-account-tile{width:88px;max-width:100%;margin-inline:auto}
            .ografi-account-wrap .ografi-account-remove{position:absolute;top:0;right:5px;width:auto;height:auto;margin:0;padding:0;z-index:2}
            .ografi-account-wrap .ografi-account-remove button{display:grid;place-items:center;box-sizing:border-box;width:22px;height:22px;min-width:0;min-height:0;margin:0;padding:0;border-radius:50%;background:var(--chip,#eee);color:inherit;border:0;cursor:pointer;line-height:1}.ografi-account-remove button svg{display:block;width:14px;height:14px;pointer-events:none}.ografi-account-remove button:hover{background:var(--line,#ddd)}.ografi-account-remove button:focus-visible{outline:2px solid var(--accent,#0866ff);outline-offset:2px}
            .ografi-account-code{display:block;margin:12px 0;font-size:13px}
            .ografi-account-code input{display:block;width:100%;box-sizing:border-box;margin-top:6px;padding:10px;border-radius:10px;border:1px solid var(--line,#ddd);background:var(--card,#fff);color:inherit}
            .ografi-account-picker{text-align:left;margin:0 0 16px;padding:0}
            .ografi-account-picker h2{font-size:18px;margin:0 0 4px}
            .ografi-account-picker p{font-size:14px;color:var(--muted,#777);margin:0 0 10px}
            .ografi-account-grid{display:flex;justify-content:center;align-items:flex-start;flex-wrap:wrap;gap:16px}.ografi-account-grid > *{flex:0 0 88px;width:88px;max-width:calc(50% - 8px)}
            .ografi-account-tile{display:flex;flex-direction:column;align-items:center;justify-content:flex-start;gap:4px;padding:0;border:0;border-radius:0;width:88px;height:auto;box-sizing:border-box;background:transparent;color:inherit;text-align:center;text-decoration:none;cursor:pointer;min-width:0}
            .ografi-account-tile:hover img,.ografi-account-tile:hover .ografi-account-plus{border-color:var(--accent,#0866ff)}.ografi-account-tile:active img,.ografi-account-tile:active .ografi-account-plus{transform:scale(.95)}
            .ografi-account-tile img,.ografi-account-plus{display:block;width:64px;height:64px;flex:0 0 64px;box-sizing:border-box;border:1px solid var(--line,#ddd);border-radius:50%;object-fit:cover;background:var(--card,#fff);transition:transform .15s,border-color .15s}
            .ografi-account-plus{display:grid;place-items:center;font-size:25px;background:var(--chip,#eee);color:var(--accent,#0866ff)}
            .ografi-account-tile b{font-size:12px;line-height:16px;max-width:90%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
            .ografi-account-tile small{font-size:10px;line-height:14px;color:var(--muted,#777)}
            html[data-theme=dark] .ografi-account-tile{background:transparent}
        </style>
    @endif
            <h1 class="text-center h1">{{ !empty($accountLogin) ? 'Çoklu hesap girişi' : 'Giriş yap' }}</h1>
            @if (empty($accountLogin))
            <p class="text-center color-gray">Topluluğa katılmak ve hesabına erişmek için giriş yap.</p>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="signin__body">
                @include('auth._social-buttons')
            </div>

            <form id="ografiAccountForm" action="{{ route(!empty($accountLogin) ? 'accounts.signin' : 'login.store') }}" method="POST">
                @csrf
                <div class="signin__body">
                    <div class="form-group">
                        <input
                            type="text"
                            name="login_name"
                            value="{{ old('login_name') }}"
                            placeholder="Kullanıcı adı veya e-posta"
                            aria-label="Kullanıcı adı veya e-posta"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>
                    <div class="form-group view-pass">
                        <input
                            type="password"
                            name="password"
                            data-pass-form="login"
                            placeholder="Şifre"
                            aria-label="Şifre"
                            autocomplete="current-password"
                            required
                        >
                        <button type="button" class="view-pass-btn" data-pass-btn="login" aria-label="Şifreyi göster" title="Şifreyi göster" aria-pressed="false"></button>
                    </div>
            @if (!empty($accountLogin) && session('account_two_factor_required'))
                <label class="ografi-account-code">İki aşamalı doğrulama kodu
                    <input type="text" name="code" autocomplete="one-time-code" required maxlength="20" placeholder="Doğrulama veya kurtarma kodu">
                </label>
            @endif
                    <div class="d-flex justify-content-between align-items-center">
                        <label class="form-check-label">
                            <input class="form-check-input" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                            <span>Beni hatırla</span>
                        </label>
                        <a href="{{ route('password.request') }}" class="link small">Şifremi unuttum</a>
                    </div>
                    <div class="signin__submit">
                        <button type="submit" class="btn btn-primary btn-lg btn-full">Giriş yap</button>
                        <a href="{{ route('register') }}" class="btn btn-secondary btn-lg btn-full">Hesap oluştur</a>
                    </div>
                </div>
            </form>

            <div class="signin__footer">
                <p class="small color-gray text-center">Henüz hesabın yok mu? <a href="{{ route('register') }}" class="link">Ücretsiz kayıt ol</a>.</p>
            </div>
        </div>
    </section>
@endsection
