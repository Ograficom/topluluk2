{{-- Ayarlar > Bildirimler: hangi olayın sitede, e-postayla ve tarayıcıda bildirileceği (SettingsController@updatePreferences,
     bildirim tablosu kipi). Saat dilimi ve 18+ seçimi değişmeden gizli alanlarla gider; sitenin denetleyicisi ikisini de bekler. --}}
@php
    $r6Kanallar = ['stream' => ['Sitede', 'Bildirimler panelinde ve sayfasında'], 'email' => ['E-posta', 'E-posta adresine gelen mektuplar'], 'push' => ['Tarayıcı', 'Site kapalıyken de bu cihaza gelir']];
    $r6Turler = [
        'replies' => ['Yanıtlar', 'Yazına yorum ya da yorumuna yanıt geldiğinde'],
        'mentions' => ['Bahsedilmeler', 'Biri seni bir yazıda ya da yorumda andığında'],
        'likes' => ['Tepkiler', 'Yazına ya da yorumuna tepki verildiğinde'],
        'followers' => ['Yeni takipçiler', 'Biri seni takip etmeye başladığında'],
        'posts' => ['Yeni yazılar', 'Takip ettiğin yazarlar ve abone olduğun kanallar yazdığında'],
        'messages' => ['Mesajlar', 'Yeni bir mesaj geldiğinde'],
        'announcements' => ['Duyurular', 'Ografi ekibinin duyuruları'],
        'security' => ['Güvenlik', 'Şifre, e-posta ve giriş değişiklikleri'],
    ];
    $r6Tercih = old('notification_preferences', $notificationPreferences);
@endphp
@include('settings._durum')
<section class="kart bolum-k ayar-b">
    @include('settings._bas', ['baslik' => 'Bildirimler', 'aciklama' => 'Neyin, nerede bildirileceğini seç.'])
    <form method="POST" action="{{ route('settings.preferences.update') }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="timezone" value="{{ $user->timezone ?: config('app.timezone') }}">
        <input type="hidden" name="show_adult_content" value="{{ $user->show_adult_content ? 1 : 0 }}">

        <div class="alan" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
            <span class="seg" role="tablist" aria-label="Bildirim yeri">
                @foreach ($r6Kanallar as $r6Kanal => [$r6Ad, $r6Aciklama])
                    <a href="#bildirim-{{ $r6Kanal }}" role="tab" id="sekme-{{ $r6Kanal }}" aria-controls="bildirim-{{ $r6Kanal }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" @class(['aktif' => $loop->first]) data-r6-bsekme="{{ $r6Kanal }}">{{ $r6Ad }}</a>
                @endforeach
            </span>
            <button type="button" data-enable-browser-notifications data-vapid-public-key="{{ $vapidPublicKey }}" data-subscription-url="{{ route('notifications.push-subscriptions.store') }}" aria-label="Tarayıcı bildirim izni" title="Tarayıcı bildirim izni" style="display:inline-grid;place-items:center;width:34px;height:34px;padding:0;border:0;border-radius:10px;background:var(--chip,#f1f1f1);color:var(--muted,#666);cursor:pointer;flex:none">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path data-permission-shackle d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v3"/></svg>
            </button>
            <span data-browser-notification-status role="status" hidden style="flex-basis:100%;font-size:12px;color:var(--muted,#666)"></span>
        </div>

        @foreach ($r6Kanallar as $r6Kanal => [$r6Ad, $r6Aciklama])
            <div class="bildirim-p" id="bildirim-{{ $r6Kanal }}" role="tabpanel" aria-labelledby="sekme-{{ $r6Kanal }}" data-r6-bpanel="{{ $r6Kanal }}" @unless ($loop->first) hidden @endunless>
                <p class="ipucu bildirim-not">{{ $r6Aciklama }}</p>
                @foreach ($r6Turler as $r6Tur => [$r6TurAd, $r6TurAciklama])
                    <input type="hidden" name="notification_preferences[{{ $r6Kanal }}][{{ $r6Tur }}]" value="0">
                    <label class="anah">
                        <div class="g"><b>{{ $r6TurAd }}</b><span>{{ $r6TurAciklama }}</span></div>
                        <input type="checkbox" name="notification_preferences[{{ $r6Kanal }}][{{ $r6Tur }}]" value="1" @checked(filter_var($r6Tercih[$r6Kanal][$r6Tur] ?? ($r6Kanal === 'push'), FILTER_VALIDATE_BOOLEAN))>
                        <i class="anahtar"></i>
                    </label>
                @endforeach
                @if ($r6Kanal === 'email')
                    <input type="hidden" name="weekly_digest" value="0">
                    <label class="anah">
                        <div class="g"><b>Haftalık özet</b><span>Takip ettiğin yazar, kanal ve etiketlerden haftanın öne çıkan yazıları, her pazar</span></div>
                        <input type="checkbox" name="weekly_digest" value="1" @checked(filter_var(old('weekly_digest', data_get($user->notification_preferences, 'weekly_digest', false)), FILTER_VALIDATE_BOOLEAN))>
                        <i class="anahtar"></i>
                    </label>
                @endif
            </div>
        @endforeach

        <div class="dug-sira"><button class="mavi b" type="submit">Kaydet</button></div>
    </form>
</section>
