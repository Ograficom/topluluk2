{{-- Bildirim satırları (yeni tasarım). Üst çubuktaki panel ve canlı akış (NotificationController::feed) bunu kullanır. --}}
@php
    // 3D görseller: public/assets/redesign/bildirim/{tür}.webp
    $r6NotificationIcons = ['replies', 'likes', 'posts', 'announcements', 'followers', 'messages', 'mentions', 'security'];
@endphp
@forelse ($headerNotifications as $notification)
    @php
        $notificationTitle = data_get($notification->data, 'title', 'Yeni bildirim');
        $notificationBody = data_get($notification->data, 'message', data_get($notification->data, 'body', 'Hesabında yeni bir hareket var.'));
        $notificationIcon = data_get($notification->data, 'category', 'announcements');
        if (! in_array($notificationIcon, $r6NotificationIcons, true)) $notificationIcon = 'announcements';
        // Yöneticiye giden yorum bildirimi "duyuru" türünde kaydedilir; görseli yorum olsun.
        if (str_starts_with((string) data_get($notification->data, 'source_key'), 'comment:') || in_array($notificationTitle, ['Yeni yorum', 'İncelenecek spam yorum'], true)) $notificationIcon = 'replies';
    @endphp
    <div @class(['bild', 'notification-item', 'yeni' => ! $notification->read_at, 'is-unread' => ! $notification->read_at])>
        @unless ($notification->read_at)<span class="okunmadi" aria-label="Okunmadı"></span>@endunless
        <span class="ikonlu">
            <span class="ikon-k" style="width:36px!important;height:36px!important;background:transparent"><img src="{{ asset('assets/redesign/bildirim/'.$notificationIcon.'.webp') }}?v=1" width="36" height="36" alt="" aria-hidden="true" decoding="async" draggable="false" style="display:block;width:36px;height:36px;object-fit:contain" /></span>
        </span>
        <div class="g">
            <a class="ac" href="{{ route('notifications.open', $notification->id) }}" aria-label="{{ $notificationTitle }}"></a>
            <b>{{ $notificationTitle }}</b> {{ $notificationBody }}
            <span><time datetime="{{ $notification->created_at?->toIso8601String() }}">{{ $notification->created_at?->diffForHumans() }}</time></span>
        </div>
        <details class="islem notification-item__actions">
            <summary aria-label="Bildirim seçenekleri"><x-redesign.icon name="ellipsis" /></summary>
            <div class="menu-k notification-item__actions-menu" style="right:0">
                <form method="POST" action="{{ route($notification->read_at ? 'notifications.mark-unread' : 'notifications.mark-read', $notification->id) }}">
                    @csrf
                    <button type="submit"><x-redesign.icon :name="$notification->read_at ? 'mail' : 'mail-open'" />{{ $notification->read_at ? 'Okunmadı say' : 'Okundu say' }}</button>
                </form>
                <form method="POST" action="{{ route('notifications.destroy', $notification->id) }}" data-confirm="Bu bildirim kalıcı olarak silinecek." data-confirm-title="Bildirim silinsin mi?" data-confirm-ok="Sil" data-confirm-danger>
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="kirmizi"><x-redesign.icon name="trash-2" />Sil</button>
                </form>
            </div>
        </details>
    </div>
@empty
    {{-- dtf gibi: boşken bir yüz ve iki satır --}}
    <div class="notification-empty">
        <i class="emo bos-yuz" aria-hidden="true">😔</i>
        <b>Henüz bildirimin yok.</b>
        <span>İyi yazılar paylaş, yorum yap; böylece burası bu kadar boş kalmaz.</span>
    </div>
@endforelse
