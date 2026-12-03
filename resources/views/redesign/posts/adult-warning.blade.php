@extends('layouts.app')

@section('r6', '1')
@section('title', '18+ içerik')

@section('content')
    <section class="kart hata-k">
        <span class="ikon-b"><x-redesign.icon name="eye-off" /></span>
        <div class="kod-n">18+</div>
        <h1>Bu yazı yetişkin içerik barındırıyor</h1>
        <p>Görmek için hesap ayarlarından 18+ içeriği açman gerekiyor.</p>
        <div class="dug-sira">
            <a class="gri b" href="{{ route('posts.index') }}">Akışa dön</a>
            @auth
                <a class="mavi b" href="{{ route('settings.edit', ['tab' => 'site']) }}">İçerik ayarlarını aç</a>
            @else
                <a class="mavi b" href="{{ route('login') }}">Giriş yap</a>
            @endauth
        </div>
    </section>
@endsection
