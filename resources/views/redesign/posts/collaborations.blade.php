{{-- Ortak gönderiler (yeni tasarım, 2026-12-08): ortak yazar olarak davet edildiğin ve yazdığın gönderiler; davet kabul,
     ret, ayrılma (PostCollaborationController@respond). Bildirimdeki "Ortak gönderi daveti" buraya gelir. Eski tasarım
     resources/views/posts/collaborations.blade.php'yi kullanmaya devam eder. --}}
@extends('layouts.app')
@section('r6', '1')
@section('title', 'Ortak gönderiler')
@section('robots', 'noindex,nofollow')

@section('content')
    <section class="kart bas-k ortak-sayfa-bas">
        <span class="ikon-k"><x-redesign.icon name="users" /></span>
        <div class="bk-ic">
            <h1>Ortak gönderiler</h1>
            <p>Ortak yazar olarak davet edildiğin ve birlikte yazdığın gönderiler.</p>
        </div>
    </section>

    <section class="kart ortak-davetler" aria-label="Ortak gönderiler">
        @if (session('status'))<p class="ortak-davet-durum" role="status">{{ session('status') }}</p>@endif
        @forelse ($posts as $post)
            @php
                $davetim = $post->collaborators->first();
                $kabulEttim = (bool) $davetim?->pivot->accepted_at;
            @endphp
            <article class="ortak-davet">
                <a class="ortak-davet-yuz" href="{{ $post->user ? route('profiles.show', $post->user) : '#' }}" tabindex="-1" aria-hidden="true"><x-redesign.avatar :user="$post->user" :size="40" /></a>
                <div class="ortak-davet-ic">
                    <a class="ortak-davet-baslik" href="{{ route('posts.show', $post) }}">{{ $post->title }}</a>
                    <span class="ortak-davet-alt">
                        <span>{{ $post->user?->displayName() ?? 'OgraFi yazarı' }}{{ $kabulEttim ? ' ile birlikte' : ' seni davet etti' }}</span>
                        <span @class(['ortak-davet-cip', 'kabul' => $kabulEttim])>@if ($kabulEttim)<x-redesign.icon name="check" />Ortak yazarsın @else<x-redesign.icon name="clock" />Davet bekliyor @endif</span>
                    </span>
                </div>
                <form class="ortak-davet-eylem" method="POST" action="{{ route('collaborations.respond', $post) }}">
                    @csrf
                    @unless ($kabulEttim)<button class="mavi" name="decision" value="accept" type="submit">Kabul et</button>@endunless
                    <button class="gri" name="decision" value="{{ $kabulEttim ? 'leave' : 'decline' }}" type="submit">{{ $kabulEttim ? 'Ayrıl' : 'Reddet' }}</button>
                </form>
            </article>
        @empty
            <div class="ortak-davet-bos">
                <x-redesign.icon name="users" />
                <b>Henüz ortak gönderin yok</b>
                <span>Biri seni bir gönderiye ortak yazar olarak davet edince burada görünür.</span>
            </div>
        @endforelse
        {{ $posts->links('layouts._pagination') }}
    </section>
@endsection
