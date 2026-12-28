{{--
    Reklam oluştur / düzenle sayfalarının sağ sütunu (tasarımdaki gibi): sağ sütundaki reklam kutusunun önizlemesi, formdaki
    başlık, açıklama, görsel ve buton yazısı değiştikçe güncellenir; altında "Nasıl işler?". Değişkenler: $r6OnResim (kayıtlı
    görselin adresi ya da null), $r6OnBaslik, $r6OnAciklama, $r6OnDugme. Gerçek kutu: r6/sag.blade.php (Sponsorlu içerik).
--}}
<section class="kutu reklam r6f-on" data-r6f-on>
    <h3>Önizleme<span class="cip-d">Sağ sütunda</span></h3>
    <div class="medya" data-r6f-on-medya data-ilk="{{ $r6OnResim }}" style="margin:0 0 12px" @if (! $r6OnResim) hidden @endif>
        <img @if ($r6OnResim) src="{{ $r6OnResim }}" @endif alt="">
    </div>
    <b data-r6f-on-baslik>{{ filled($r6OnBaslik) ? $r6OnBaslik : 'Reklam başlığı' }}</b>
    <p data-r6f-on-metin>{{ filled($r6OnAciklama) ? \Illuminate\Support\Str::limit($r6OnAciklama, 150) : 'Reklamda görünecek kısa açıklama' }}</p>
    <span class="mavi tam" data-r6f-on-dugme>{{ $r6OnDugme ?: 'Daha fazla bilgi al' }}</span>
</section>
<link rel="stylesheet" href="{{ asset('assets/redesign/reels-reklam.css') }}?v={{ @filemtime(public_path('assets/redesign/reels-reklam.css')) }}">
<section class="kutu" data-r6f-on-reels hidden>
    <h3>Önizleme<span class="cip-d">Reels içinde</span></h3>
    <div style="display:grid;align-content:end;height:300px;padding:10px;border-radius:14px;background:linear-gradient(#3a3a3a,#111)">
        <div class="rr">
            <span class="rr-gorsel"><img data-rr-resim alt="" hidden></span>
            <div class="rr-ic"><span class="rr-etiket" data-rr-sirket>Reklam</span><b class="rr-baslik" data-rr-baslik>Reklam başlığı</b><span class="rr-dug" data-rr-dugme>İncele</span></div>
            <span class="rr-kapat" aria-hidden="true"><x-redesign.icon name="x" /></span>
        </div>
    </div>
</section>
<section class="kutu">
    <h3>Nasıl işler?</h3>
    <div class="hk"><x-redesign.icon name="send" />Başvurunu gönder</div>
    <div class="hk"><x-redesign.icon name="shield-check" />Yönetici onaylar</div>
    <div class="hk"><x-redesign.icon name="megaphone" />Reklam seçtiğin tarihlerde yayına girer</div>
</section>

@push('scripts')
    <script>
        (() => {
            const kutu = document.querySelector('[data-r6f-on]');
            const form = document.querySelector('[data-r6f-reklam]');
            if (!kutu || !form) return;
            const alan = ad => form.elements.namedItem(ad);
            const baslik = kutu.querySelector('[data-r6f-on-baslik]');
            const metin = kutu.querySelector('[data-r6f-on-metin]');
            const dugme = kutu.querySelector('[data-r6f-on-dugme]');
            const medya = kutu.querySelector('[data-r6f-on-medya]');
            const resim = medya.querySelector('img');
            const ilk = medya.dataset.ilk || '';
            let yeni = '';
            // Sağ sütundaki gibi: açıklama 150 karakterde kesilir (Str::limit)
            const kisalt = metin => metin.length > 150 ? metin.slice(0, 150).trimEnd() + '...' : metin;

            const yaz = () => {
                baslik.textContent = alan('title')?.value.trim() || 'Reklam başlığı';
                metin.textContent = kisalt(alan('description')?.value.trim() || '') || 'Reklamda görünecek kısa açıklama';
                dugme.textContent = alan('button_text')?.value || 'Daha fazla bilgi al';
                const kaldir = alan('remove_image');
                const adres = yeni || (kaldir && kaldir.checked ? '' : ilk);
                medya.hidden = !adres;
                if (adres) resim.src = adres; else resim.removeAttribute('src');
                // Reels içi kutunun önizlemesi
                const reels = document.querySelector('[data-r6f-on-reels]');
                const sirket = alan('advertiser_company_name')?.value.trim() || '';
                reels.querySelector('[data-rr-sirket]').textContent = sirket ? `Reklam · ${sirket}` : 'Reklam';
                reels.querySelector('[data-rr-baslik]').textContent = alan('title')?.value.trim() || sirket || 'Reklam başlığı';
                reels.querySelector('[data-rr-dugme]').textContent = dugme.textContent;
                const reelsResim = reels.querySelector('[data-rr-resim]');
                reelsResim.hidden = !adres;
                if (adres) reelsResim.src = adres;
            };

            ['advertiser_company_name', 'title', 'description', 'button_text', 'remove_image'].forEach(ad => {
                const girdi = alan(ad);
                if (!girdi) return;
                girdi.addEventListener('input', yaz);
                girdi.addEventListener('change', yaz);
            });
            alan('image')?.addEventListener('change', event => {
                const dosya = event.target.files && event.target.files[0];
                if (!dosya || !dosya.type.startsWith('image/')) { yeni = ''; yaz(); return; }
                const okuyucu = new FileReader();
                okuyucu.onload = () => { yeni = okuyucu.result; yaz(); };
                okuyucu.readAsDataURL(dosya);
            });
            yaz();
        })();
    </script>
@endpush
