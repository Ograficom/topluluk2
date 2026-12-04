@extends('layouts.app')

@section('r6', '1')
@section('title', 'Bildirimler')
@section('robots', 'noindex,follow')

@section('content')
    <section class="kart notification-inbox r6-inbox">
        <div class="sayfa-bas">
            <h1>Bildirimler</h1>
            <span class="acilir sag-ac">
                <button type="button" class="idug" data-r6-ac="r6InboxActions" aria-expanded="false" aria-haspopup="menu" aria-label="Bildirim işlemleri"><x-redesign.icon name="ellipsis" /></button>
                <span class="menu-k" id="r6InboxActions" role="menu" hidden style="top:44px">
                    <button type="submit" form="notificationInboxReadAll"><x-redesign.icon name="check-check" />Tümünü okundu say</button>
                    <button type="submit" form="notificationInboxDeleteAll" class="kirmizi"><x-redesign.icon name="trash-2" />Tümünü sil</button>
                </span>
            </span>
        </div>
        <form id="notificationInboxReadAll" method="POST" action="{{ route('notifications.read-all') }}" hidden>@csrf</form>
        <form id="notificationInboxDeleteAll" method="POST" action="{{ route('notifications.destroy-all') }}" onsubmit="return confirm('Tüm bildirimlerini silmek istiyor musun?')" hidden>@csrf @method('DELETE')</form>
        <div class="bild-liste">
            @if ($notifications->isEmpty())
                <div class="r6-inbox-empty">
                    <span class="r6-inbox-symbol"><x-redesign.icon name="bell" /></span>
                    <h2>Henüz bildirim yok</h2>
                    <p>Yeni etkileşimler ve hesap bildirimlerin burada görünecek.</p>
                    <a href="{{ route('posts.index') }}">Ana sayfaya dön</a>
                </div>
            @else
                @include('layouts._notification-items', ['headerNotifications' => $notifications])
            @endif
        </div>
    </section>
    @include('layouts._pagination', ['paginator' => $notifications])
<style>
    .r6-inbox{padding:0 0 8px;overflow:visible}
    .r6-inbox .sayfa-bas{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid var(--line)}
    .r6-inbox .sayfa-bas h1{margin:0;font:600 20px/28px var(--font)}
    .r6-inbox .bild-liste{padding:8px}
    .r6-inbox .bild{gap:12px;padding:12px;border-radius:10px;margin:0 0 4px;background:transparent}
    .r6-inbox .bild.is-unread{background:#f3f3f3}
    html[data-theme=dark] .r6-inbox .bild.is-unread{background:#303030}
    .r6-inbox .bild .ikonlu .ikon-k{background:transparent;color:var(--muted);width:34px!important;height:34px!important}
    .r6-inbox .bild .ikonlu svg{color:var(--muted);width:20px;height:20px}
    .r6-inbox .bild .g{font:400 14px/21px var(--font);color:var(--muted);overflow-wrap:anywhere}
    .r6-inbox .bild .g b{display:block;color:var(--ink);font-weight:600;margin-bottom:3px}
    .r6-inbox .bild .g span{font-size:12px;margin-top:5px}
    .r6-inbox .bild .okunmadi{display:none}
    .r6-inbox .sayfa-bas .acilir{z-index:30}
    .r6-inbox-empty{display:flex;flex-direction:column;align-items:center;text-align:center;padding:52px 20px 60px;gap:0}
    .r6-inbox-symbol{display:grid;place-items:center;width:64px;height:64px;border-radius:20px;background:var(--chip);color:var(--muted);margin-bottom:18px}
    .r6-inbox-symbol svg{width:30px;height:30px}
    .r6-inbox-empty h2{font:600 18px/25px var(--font);margin:0 0 8px;color:var(--ink)}
    .r6-inbox-empty p{font:400 14px/21px var(--font);color:var(--muted);max-width:290px;margin:0 0 22px}
    .r6-inbox-empty a{display:inline-flex;align-items:center;min-height:40px;padding:0 18px;border-radius:10px;background:var(--chip);color:var(--ink);font:500 14px/20px var(--font)}
    @media(max-width:700px){.r6-inbox .sayfa-bas{padding:12px 16px}.r6-inbox .bild{padding:10px 8px;gap:8px}.r6-inbox-empty{padding:42px 16px 48px}}
</style>
@endsection
