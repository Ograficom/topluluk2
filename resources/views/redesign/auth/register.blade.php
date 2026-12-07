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
        <div class="alan" style="margin-top:10px">
            <label class="girdi">
                <x-redesign.icon name="at-sign" />
                <input type="text" name="username" id="signup-name" value="{{ old('username') }}" placeholder="Kullanıcı adı" aria-label="Kullanıcı adı" autocomplete="nickname" maxlength="30" spellcheck="false" required>
                <button type="button" class="sag-y" id="username-check" title="Kullanıcı adını kontrol et" aria-label="Kullanıcı adını kontrol et">Kontrol et</button>
            </label>
            <p class="ipucu">E-posta adresinden bağımsız, kendine ait kullanıcı adını seç.</p>
            <p class="ipucu" id="result-registration" aria-live="polite"></p>
        </div>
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

@push('scripts')
    <script>
        (() => {
            const input = document.getElementById('signup-name');
            const button = document.getElementById('username-check');
            const result = document.getElementById('result-registration');
            if (!input || !button || !result) return;
            const showResult = (message, available) => {
                result.textContent = message;
                result.classList.toggle('tamam-m', available === true);
                result.classList.toggle('hata-m', available === false);
            };
            input.addEventListener('input', () => { result.textContent = ''; result.classList.remove('tamam-m', 'hata-m'); });
            button.addEventListener('click', async () => {
                const username = input.value.trim();
                if (!username) { showResult('Önce kullanıcı adı gir.', false); input.focus(); return; }
                button.disabled = true;
                button.textContent = 'Kontrol ediliyor…';
                result.textContent = '';
                try {
                    const url = new URL(@json(route('username.check')), window.location.origin);
                    url.searchParams.set('username', username);
                    const response = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    const data = await response.json();
                    if (!response.ok) { showResult(data.errors?.username?.[0] || 'Kullanıcı adı kontrol edilemedi.', false); return; }
                    showResult(data.message, data.available);
                } catch (error) {
                    showResult('Bağlantı hatası. Tekrar dene.', false);
                } finally {
                    button.disabled = false;
                    button.textContent = 'Kontrol et';
                }
            });
        })();
    </script>
@endpush
