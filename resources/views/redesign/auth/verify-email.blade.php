@extends('layouts.app')

{{--
    E-posta doğrulama (yeni tasarım, tasarım 6'nın eposta-dogrula.html'i). EmailVerificationController@notice gösterir;
    "Kodu gönder" verification.send'e POST eder (istek sınırı 6/dk), gönderildikten sonra 59 saniyelik sayaç eski sayfadaki
    gibi çalışır. "Çıkış yap" logout'a POST eder. Gönderildi bildirimini (session status) düzenin kendisi gösterir.
--}}

@section('r6', '1')
@section('r6-duzen', 'tek')
@section('title', 'E-posta adresini doğrula')

@section('content')
    <section class="kart giris-k dogrula-k">
        <div class="ikon-b"><x-redesign.icon name="mail-check" /></div>
        <h1>E-posta adresini doğrula</h1>
        <p class="alt-y">Hesabını kullanmaya başlamadan önce e-posta adresini doğrulaman gerekiyor. <b>{{ auth()->user()?->email }}</b> adresine gönderdiğimiz doğrulama bağlantısına tıkla.</p>
        @include('auth._errors')

        <form action="{{ route('verification.send') }}" method="POST">
            @csrf
            <div class="dug-sira">
                <button class="mavi b tam verify-send-button" type="submit">
                    <span>Kodu gönder</span>
                    <span class="sayac" data-verify-countdown hidden>59</span>
                </button>
            </div>
        </form>
        <p class="alt-y dogrula-not">E-posta gelmediyse spam klasörüne bak<span data-verify-wait hidden>, <span data-verify-left>59</span> saniye sonra yeniden gönderebilirsin</span>.</p>

        <div class="dip">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="cikis-d" type="submit"><x-redesign.icon name="log-out" />Çıkış yap</button>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const button = document.querySelector('.verify-send-button');
            const countdown = document.querySelector('[data-verify-countdown]');
            const wait = document.querySelector('[data-verify-wait]');
            const left = document.querySelector('[data-verify-left]');

            if (!button || !countdown) return;

            let remaining = 59;
            let interval = null;

            const paint = () => {
                countdown.textContent = remaining;
                if (left) left.textContent = remaining;
            };

            const startCountdown = () => {
                if (interval) window.clearInterval(interval);

                remaining = 59;
                button.disabled = true;
                button.setAttribute('aria-disabled', 'true');
                countdown.hidden = false;
                if (wait) wait.hidden = false;
                paint();

                interval = window.setInterval(() => {
                    remaining -= 1;
                    paint();

                    if (remaining <= 0) {
                        window.clearInterval(interval);
                        interval = null;
                        countdown.hidden = true;
                        if (wait) wait.hidden = true;
                        button.disabled = false;
                        button.removeAttribute('aria-disabled');
                    }
                }, 1000);
            };

            @if (session('status'))
                startCountdown();
            @endif
        })();
    </script>
@endpush
