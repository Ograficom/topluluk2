@extends('layouts.app')

@section('r6', '1')
@section('title', 'Bildirimler')
@section('robots', 'noindex,follow')

@section('content')
    <section class="kart notification-inbox" style="padding-bottom:8px">
        <div class="sayfa-bas">
            <h1>Bildirimler</h1>
            <span class="acilir sag-ac">
                <button type="button" class="idug" data-r6-ac="r6BildirimMenu" aria-expanded="false" aria-haspopup="menu" aria-label="Bildirim işlemleri"><x-redesign.icon name="ellipsis" /></button>
                <span class="menu-k" id="r6BildirimMenu" role="menu" hidden style="top:44px">
                    <button type="submit" form="notificationInboxReadAll"><x-redesign.icon name="check-check" />Tümünü okundu say</button>
                    <button type="submit" form="notificationInboxDeleteAll" class="kirmizi"><x-redesign.icon name="trash-2" />Tümünü sil</button>
                </span>
            </span>
        </div>
        <form id="notificationInboxReadAll" method="POST" action="{{ route('notifications.read-all') }}" hidden>@csrf</form>
        <form id="notificationInboxDeleteAll" method="POST" action="{{ route('notifications.destroy-all') }}" onsubmit="return confirm('Tüm bildirimlerini silmek istiyor musun?')" hidden>@csrf @method('DELETE')</form>
        <div class="bild-liste" style="margin-top:8px">
            @include('layouts._notification-items', ['headerNotifications' => $notifications])
        </div>
    </section>
    @include('layouts._pagination', ['paginator' => $notifications])
@endsection
