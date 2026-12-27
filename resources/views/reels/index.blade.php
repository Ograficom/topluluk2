@extends('layouts.app')

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', 'Reels')
@section('description', 'OgraFi topluluğunun paylaştığı videolar ve seçilmiş kısa videolar tek akışta.')
@section('canonical', route('reels.index'))

@section('content')
    <link rel="stylesheet" href="{{ asset('assets/redesign/reels.css') }}?v={{ @filemtime(public_path('assets/redesign/reels.css')) }}">
    <h1 class="reels-baslik">Reels</h1>
    @if ($items->isEmpty())
        <section class="kart bos reels-bos">
            <h2>Henüz reels yok</h2>
            <p>Videolu bir yazı paylaşıldığında burada görünür.</p>
        </section>
    @else
        <section class="reels" aria-label="Reels akışı" data-reels data-adres="{{ route('reels.index') }}" data-sayfa="{{ $page }}" data-devam="{{ $more ? '1' : '0' }}">
            <div class="reels-liste" data-reels-liste tabindex="0">
                @include('reels._items', ['items' => $items])
            </div>
            <div class="reels-gezin">
                <button type="button" data-reels-git="-1" aria-label="Önceki video"><x-redesign.icon name="chevron-up" /></button>
                <button type="button" data-reels-git="1" aria-label="Sonraki video"><x-redesign.icon name="chevron-down" /></button>
            </div>
        </section>
        <script src="{{ asset('assets/redesign/reels.js') }}?v={{ @filemtime(public_path('assets/redesign/reels.js')) }}" defer></script>
    @endif
@endsection
