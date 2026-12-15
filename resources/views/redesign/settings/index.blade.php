@extends('layouts.app')

{{--
    Ayarlar (yeni tasarım, dtf.ru'nun ayarları gibi): /settings bölümlerin listesi, /settings/{bölüm} bir bölüm.
    Veriler SettingsController@edit'ten gelir (user, blockedUsers, socialAccounts, timezones, notificationPreferences...).
    Eski sekme adresleri (?tab=blacklist gibi, sitenin kendi yönlendirmeleri) karşılık gelen bölümü açar.
--}}

@php
    $r6Bolumler = [
        'blog' => ['baslik' => 'Hesap ayarları', 'alt' => 'Ad, kullanıcı adı, biyografi', 'ikon' => 'user-round'],
        'akis' => ['baslik' => 'Akış', 'alt' => 'Akış ayarları, yorumlar, filtreleme, engellenenler', 'ikon' => 'newspaper'],
        'genel' => ['baslik' => 'Genel', 'alt' => 'Giriş yöntemleri, hesap silme', 'ikon' => 'settings'],
        'tasarim' => ['baslik' => 'Tasarım', 'alt' => 'Açık, koyu, özel temalar', 'ikon' => 'palette'],
        'bildirimler' => ['baslik' => 'Bildirimler', 'alt' => 'Bildirimler, e-postalar', 'ikon' => 'bell'],
        'pro' => ['baslik' => 'Pro abonelik', 'alt' => 'Ödeme, destek', 'ikon' => 'badge-check'],
        'engellenenler' => ['baslik' => 'Engellenenler', 'alt' => 'Engellediğin kullanıcılar', 'ikon' => 'user-x', 'ust' => 'akis'],
    ];
    $r6EskiSekme = ['profile' => 'blog', 'site' => 'genel', 'cookies' => 'genel', 'security' => 'genel', 'blacklist' => 'engellenenler', 'verify' => 'genel', 'delete' => 'genel'];
    $r6Bolum = request()->route('section') ?? (request()->filled('tab') ? ($r6EskiSekme[request('tab')] ?? null) : null);
    $r6Bolum = isset($r6Bolumler[$r6Bolum]) ? $r6Bolum : null;
@endphp

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', $r6Bolum ? $r6Bolumler[$r6Bolum]['baslik'].' · Ayarlar' : 'Ayarlar')
@section('robots', 'noindex,nofollow')

@section('content')
    @if ($r6Bolum)
        @include('settings._'.$r6Bolum, ['r6Bolumler' => $r6Bolumler])
    @else
        @include('settings._durum')
        <section class="kart ayar-liste">
            <h1>Ayarlar</h1>
            <nav aria-label="Ayarlar">
                @foreach ($r6Bolumler as $r6Slug => $r6B)
                    @continue(isset($r6B['ust']))
                    <a href="{{ route('settings.section', $r6Slug) }}">
                        <x-redesign.icon :name="$r6B['ikon']" />
                        <span class="g"><b>{{ $r6B['baslik'] }}</b><span>{{ $r6B['alt'] }}</span></span>
                        @if ($r6Slug === 'pro' && $user->isPro())<span class="cip-d mavi-c">Pro</span>@endif
                        <x-redesign.icon name="chevron-right" class="ok" />
                    </a>
                @endforeach
            </nav>
        </section>
    @endif
@endsection

@push('scripts')
    @include('settings._betikler', ['r6Bolum' => $r6Bolum])
@endpush
