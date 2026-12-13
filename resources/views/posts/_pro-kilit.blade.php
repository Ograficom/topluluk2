{{-- PRO'ya özel yazı (2026-12-13): PRO olmayan okur ilk paragrafları görür, devamı için bu kart. Değişken: $post --}}
<div class="r6-pro-kilit" role="region" aria-label="PRO üyelere özel içerik">
    <div class="r6-pro-kilit-sis" aria-hidden="true"></div>
    <div class="r6-pro-kilit-kart">
        <img src="{{ asset('assets/pro/ografi-pro-mark.svg') }}" width="48" height="48" alt="" aria-hidden="true" decoding="async">
        <b>Bu yazının devamı PRO üyelere özel</b>
        <p>{{ $post->user?->displayName() ?? 'Yazar' }} bu yazıyı PRO üyeleri için yayınladı. PRO ile tamamını okuyabilir, yazarı destekleyebilirsin.</p>
        <div class="r6-pro-kilit-dug">
            <a class="r6-pro-kilit-ana" href="{{ route('pro.index') }}">PRO'ya geç</a>
            @guest<a class="r6-pro-kilit-gir" href="{{ route('login') }}">Giriş yap</a>@endguest
        </div>
    </div>
</div>
