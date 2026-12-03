@extends('layouts.app')

{{--
    Yeni yazı sayfası, /posts/create doğrudan açılınca (yeni tasarım, tasarım 6'nın yaz.html çerçevesi: sol menü, ortada
    yazı kartı, sağ sütun). Aynı görünüm düzenleme (posts.edit) ve yorumla yeniden paylaşma (posts.reposts.create) sayfalarıdır.

    Ortadaki form sitenin kendi formudur: resources/views/posts/create.blade.php'nin içerik bölümü her istekte o dosyadan
    okunup olduğu gibi çizilir (editor.js, bloklar, görseller, video, etiketler, konum, widget, yayın ayarları, alıntı ve
    yayımlama akışı). Kopyası burada tutulmaz: form değiştikçe hem bu sayfa hem "Yaz" penceresi kendiliğinden günceldir.
    "Yaz" penceresi (layouts/_post-composer) bu sayfayı getirip içindeki .post-create-modal-page'i alır; o yüzden form
    işaretlemesi ve betikleri değişmeden kalır. Burada yalnız pencere yerine sayfanın içinde durur (ek-sayfalar.css).
--}}

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', isset($post) ? 'Yazıyı düzenle' : 'Yazı oluştur')

@php
    $r6Kaynak = (string) file_get_contents(resource_path('views/posts/create.blade.php'));
    $r6Bas = strpos($r6Kaynak, "@section('content')");
    $r6Son = strrpos($r6Kaynak, '@endsection');
    if ($r6Bas === false || $r6Son === false || $r6Son <= $r6Bas) {
        throw new \RuntimeException('posts/create.blade.php: @section(\'content\') ... @endsection bulunamadı; yeni tasarımın yazı sayfası (redesign/posts/create) güncellenmeli.');
    }
    $r6Form = substr($r6Kaynak, $r6Bas + strlen("@section('content')"), $r6Son - $r6Bas - strlen("@section('content')"));
@endphp

@section('content')
    <div class="r6-yazi-sayfa">
        {!! \Illuminate\Support\Facades\Blade::render($r6Form, array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1, 'r6Kaynak' => 1, 'r6Form' => 1])) !!}
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const kok = document.querySelector('.r6-yazi-sayfa > #createPostModal');
    if (!kok) return;

    // Form bu sayfanın içinde durduğundan "Yaz" (ve öteki pencere bağlantıları) ikinci bir pencere açmasın: aynı kimlikli iki
    // form çakışır. Bu sayfanın kendisine giden bağlantı forma götürür, ötekiler sayfayı açar (pencere betiğinden önce çalışır).
    document.addEventListener('click', event => {
        const tetik = event.target.closest?.('[data-post-composer-trigger]');
        if (!tetik || !tetik.href || kok.contains(tetik)) return;
        event.stopImmediatePropagation();
        if (event.button > 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const hedef = new URL(tetik.href, window.location.href);
        if (hedef.pathname === window.location.pathname && !hedef.search) {
            kok.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            kok.querySelector('#quote-comment, #post-title')?.focus({ preventScroll: true });
        } else {
            window.location.href = tetik.href;
        }
    }, true);

    // Etiket ve Konum pencereleri açılırken formun kökünü gizler (pencerede doğru); sayfada orta sütun boş kalmasın diye
    // form görünür kalır, ara pencere yine üstte açılır.
    new MutationObserver(() => {
        if (kok.style.display === 'none') kok.style.removeProperty('display');
    }).observe(kok, { attributes: true, attributeFilter: ['style'] });
})();
</script>
@endpush
