@extends('layouts.app')

@section('r6', '1')
@section('title', 'Etiket bulutu')

@section('content')
    @include('r6.sayfa-basi', ['ikon' => 'tags', 'baslik' => 'Etiket bulutu', 'aciklama' => 'Yayımlanmış yazılardaki konulara göre keşfet.'])
    <section class="kart liste" style="padding:20px">
        @if ($tags->isNotEmpty())
            <div class="cipler bulut">
                @foreach ($tags as $tag)
                    <a href="{{ route('tags.show', ['tag' => $tag->slug]) }}">#{{ $tag->name }}<small>{{ \App\Support\CompactNumber::format($tag->posts_count) }}</small></a>
                @endforeach
            </div>
        @else
            <p style="color:var(--muted)">Henüz etiket eklenmemiş.</p>
        @endif
    </section>
@endsection
