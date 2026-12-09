@extends('layouts.app')

@section('r6', '1')
@section('title', '404')
@section('robots', 'noindex,follow')

@section('content')
    <section class="{{ !empty($redesign) ? 'kart bos' : 'card card-body empty-state' }}">
        <img src="{{ asset('assets/redesign/empty-following.svg') }}?v=trace-2" alt="" width="96" height="96" decoding="async" draggable="false" aria-hidden="true" style="display:block;width:96px;height:auto;aspect-ratio:1;max-width:100%;object-fit:contain;flex-shrink:0;margin:0 auto 4px;">
        <h1 style="margin:0;font-size:17px;font-weight:500;line-height:26px;color:var(--ink, inherit)">404</h1>
        <p>Aradığın sayfa bulunamadı.</p>
        <a class="{{ !empty($redesign) ? 'mavi' : 'btn btn-primary btn-md' }}" href="{{ route('posts.index') }}">Ana sayfaya dön</a>
    </section>
@endsection
