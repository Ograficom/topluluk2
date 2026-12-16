{{-- Kar: hazır kütüphane Canop/snow (MIT, https://github.com/Canop/snow, public/assets/redesign/vendor/canop-snow.js).
     Seyrek yağar, ekranın altında birikir. Tuvali alt menünün (z-index 30) altında tutulur: telefonda kar menünün
     iki yanında ve altında görünür, menüyü kapatmaz. Taneler beyaz kartlarda da görünsün diye hafif mavi gölge.
     "Hareketi azalt" açık okurda hiç çalışmaz. --}}
<script src="{{ asset('assets/redesign/vendor/canop-snow.js') }}?v=1" defer></script>
<script>
addEventListener('DOMContentLoaded', () => {
    if (!window.snow || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const telefon = innerWidth <= 700;
    const koyu = document.documentElement.dataset.theme === 'dark';
    window.snow.start({
        flakeCount: telefon ? 45 : 90,   // seyrek
        maxRadius: 2.6,
        minSpeed: .6,
        maxSpeed: 1.8,
        wind: 0,
        color: koyu ? '#e9eff6' : '#ffffff',
        stickingRatio: 7,                 // tane az olduğu için her tane daha çok kar bırakır (birikinti bir-iki dakikada oluşur)
        maxHeightRatio: telefon ? .07 : .05,  // birikintinin en çok yüksekliği: ekran yüksekliğinin %7'si (telefon), %5'i (masaüstü)
    });
    const tuval = document.getElementById('snow-canvas');
    if (tuval) {
        tuval.style.zIndex = 29;
        if (!koyu) tuval.style.filter = 'drop-shadow(0 0 1.5px rgba(90,130,180,.8))';
    }
});
</script>
