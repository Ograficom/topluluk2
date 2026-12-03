@extends('layouts.app')

@section('r6', '1')
@section('title', 'RSS akışı')
@section('description', 'OgraFi üzerinde takip ettiğiniz dış kaynaklardan derlenen RSS haberleri.')

@section('content')
    <section class="kart bas-k">
        <span class="ikon-k"><x-redesign.icon name="rss" /></span>
        <div class="bk-ic">
            <h1>RSS akışı</h1>
            <p>Takip edilen sitelerin en yeni yazıları tek yerde.@if ($lastUpdatedAt) Son kontrol: {{ \Illuminate\Support\Carbon::parse($lastUpdatedAt)->format('d.m.Y H:i') }}.@endif</p>
        </div>
    </section>
    @if ($sources->isNotEmpty())
        <section class="kart" style="padding:14px 20px">
            <div class="cipler" aria-label="RSS kaynak filtresi">
                <a href="{{ route('rss.reader') }}" @class(['secili-c' => ! $selectedSource])>Tümü</a>
                @foreach ($sources as $source)
                    <a href="{{ route('rss.reader', ['source' => $source->id]) }}" @class(['secili-c' => (int) $selectedSource === $source->id])>{{ $source->name }}</a>
                @endforeach
            </div>
        </section>
    @endif
    @if ($items->isNotEmpty())
        <section class="kart">
            @foreach ($items as $item)
                <article class="oge">
                    <div class="g">
                        <div class="ust-b"><em>{{ $item->source->name }}</em>@if ($item->author)<span>· {{ $item->author }}</span>@endif<span>· {{ ($item->published_at ?? $item->created_at)->diffForHumans() }}</span></div>
                        <h3><a href="{{ $item->link }}" target="_blank" rel="noopener noreferrer">{{ $item->title }}</a></h3>
                        @if ($item->summary)<p>{{ $item->summary }}</p>@endif
                        <div class="alt-b"><a href="{{ $item->link }}" target="_blank" rel="noopener noreferrer">Kaynağı oku<x-redesign.icon name="arrow-up-right" /></a></div>
                    </div>
                    @if ($item->image_url)
                        <img src="{{ $item->image_url }}" alt="" loading="lazy" referrerpolicy="no-referrer">
                    @endif
                </article>
            @endforeach
        </section>
    @else
        @include('r6.bos', ['ikon' => 'rss', 'baslik' => 'Henüz RSS içeriği yok', 'aciklama' => 'Yönetim panelinden RSS kaynakları eklendiğinde içerikler burada görünür.'])
    @endif
    @include('layouts._pagination', ['paginator' => $items])
@endsection
