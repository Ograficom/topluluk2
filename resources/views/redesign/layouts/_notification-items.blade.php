{{-- Bildirim satırları (yeni tasarım). Üst çubuktaki panel ve canlı akış (NotificationController::feed) bunu kullanır.
    Aynı türdeki bildirimler iPhone'daki gibi yığın olur: önde en yenisi durur, dokununca açılır (ozellikler.js, ozellikler.css). --}}
@php
    // 3D görseller: public/assets/redesign/bildirim/{tür}.webp
    $r6NotificationLabels = [
        'replies' => 'Yorumlar', 'likes' => 'Beğeniler', 'posts' => 'Yeni yazılar', 'announcements' => 'Duyurular',
        'followers' => 'Takipçiler', 'messages' => 'Mesajlar', 'mentions' => 'Bahsetmeler', 'security' => 'Güvenlik',
    ];
    $r6NotificationKind = function ($notification) use ($r6NotificationLabels): string {
        // Yöneticiye giden yorum bildirimi "duyuru" türünde kaydedilir; yorumlarla birlikte dursun.
        if (str_starts_with((string) data_get($notification->data, 'source_key'), 'comment:')
            || in_array(data_get($notification->data, 'title'), ['Yeni yorum', 'İncelenecek spam yorum'], true)) return 'replies';
        $category = data_get($notification->data, 'category', 'announcements');

        return is_string($category) && isset($r6NotificationLabels[$category]) ? $category : 'announcements';
    };
    // Duyurular başlığına göre ayrılır: reklam başvurusu ile şikâyet aynı yığına girmesin.
    $r6NotificationGroups = collect($headerNotifications instanceof \Illuminate\Contracts\Pagination\Paginator ? $headerNotifications->items() : $headerNotifications)
        ->groupBy(function ($notification) use ($r6NotificationKind): string {
            $kind = $r6NotificationKind($notification);

            return $kind === 'announcements' ? $kind.'-'.substr(md5((string) data_get($notification->data, 'title')), 0, 8) : $kind;
        });
@endphp
@forelse ($r6NotificationGroups as $r6GroupKey => $r6Group)
    @php
        $r6Lead = $r6Group->first();
        $notificationIcon = $r6NotificationKind($r6Lead);
        $r6More = $r6Group->count() - 1;
        $r6MoreUnread = $r6Group->slice(1)->whereNull('read_at')->count();
        $r6GroupName = $notificationIcon === 'announcements' ? data_get($r6Lead->data, 'title', 'Duyurular') : $r6NotificationLabels[$notificationIcon];
    @endphp
    @if ($r6More === 0)
        @include('redesign.layouts._notification-row', ['notification' => $r6Lead])
    @else
        <section @class(['bild-grup', 'bild-grup--iki' => $r6More === 1]) data-bild-grup="{{ $r6GroupKey }}" aria-label="{{ $r6GroupName }}">
            <div class="bild-grup__bas"><b>{{ $r6GroupName }}</b><button type="button" data-bild-kapat>Daha az göster</button></div>
            <div class="bild-grup__on">
                @include('redesign.layouts._notification-row', ['notification' => $r6Lead])
                <button type="button" class="bild-grup__ac" data-bild-ac aria-expanded="false" aria-label="{{ $r6GroupName }}: {{ $r6More }} bildirim daha, genişlet"></button>
                <span class="bild-grup__say" aria-hidden="true">{{ $r6More }} bildirim daha @if ($r6MoreUnread)<i>{{ $r6MoreUnread }} yeni</i>@endif</span>
            </div>
            <div class="bild-grup__diger"><div>
                @foreach ($r6Group->slice(1) as $notification)
                    @include('redesign.layouts._notification-row', ['notification' => $notification])
                @endforeach
            </div></div>
        </section>
    @endif
@empty
    {{-- dtf gibi: boşken bir yüz ve iki satır --}}
    <div class="notification-empty">
        <i class="emo bos-yuz" aria-hidden="true">😔</i>
        <b>Henüz bildirimin yok.</b>
        <span>İyi yazılar paylaş, yorum yap; böylece burası bu kadar boş kalmaz.</span>
    </div>
@endforelse
