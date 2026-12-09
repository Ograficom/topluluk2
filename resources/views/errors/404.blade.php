@extends('layouts.app')

@section('r6', '1')
@section('title', '404')
@section('robots', 'noindex,follow')

@section('content')
    <section class="{{ !empty($redesign) ? 'kart bos' : 'card card-body empty-state' }}">
        <h1 style="margin:0;text-align:center;font-size:clamp(48px,8vw,80px);font-weight:700;line-height:1.2;color:var(--ink, inherit)">404</h1>
    </section>
@endsection
