@extends('layouts.app')

@section('r6', '1')
@section('title', '404')
@section('robots', 'noindex,follow')

@push('head')
    <style id="ografi-404-skeleton-styles">
        [data-404-skeleton] {
            --error-sk-base: #e3e3e3;
            --error-sk-shine: rgba(255, 255, 255, .58);
        }
        html[data-theme="dark"] [data-404-skeleton] {
            --error-sk-base: #37393c;
            --error-sk-shine: rgba(255, 255, 255, .075);
        }
        [data-404-skeleton] .error-404-image {
            display: block;
            width: 96px;
            height: 96px;
            max-width: 100%;
            flex-shrink: 0;
            margin: 0 auto 4px;
        }
        @keyframes ografi-404-shimmer {
            from { background-position: 150% 0; }
            to { background-position: -150% 0; }
        }
        @keyframes ografi-404-reveal {
            from { opacity: .8; }
            to { opacity: 1; }
        }
        .ografi-404-loading [data-404-skeleton] > :is(.error-404-image, h1, p, a) {
            position: relative;
            visibility: hidden;
            pointer-events: none;
        }
        .ografi-404-loading [data-404-skeleton] > :is(.error-404-image, h1, p, a)::after {
            content: "";
            position: absolute;
            inset: 0;
            visibility: visible;
            pointer-events: none;
            border-radius: 999px;
            background-color: var(--error-sk-base);
            background-image: linear-gradient(90deg, transparent 30%, var(--error-sk-shine) 50%, transparent 70%);
            background-size: 220% 100%;
            animation: ografi-404-shimmer 1.7s linear infinite;
        }
        .ografi-404-loading [data-404-skeleton] > .error-404-image::after {
            border-radius: 20px;
        }
        .ografi-404-loading [data-404-skeleton] > :is(h1,p)::after {
            inset: 0;
            top: 50%;
            bottom: auto;
            height: 11px;
            transform: translateY(-50%);
        }
        .ografi-404-loading [data-404-skeleton] > h1::after {
            height: 12px;
        }
        .ografi-404-ready [data-404-skeleton] > * {
            animation: ografi-404-reveal .18s ease-out both;
        }
        @media (prefers-reduced-motion: reduce) {
            .ografi-404-loading [data-404-skeleton] > *::after,
            .ografi-404-ready [data-404-skeleton] > * {
                animation: none !important;
            }
        }
    </style>
    <script>
        (() => {
            const root = document.documentElement;
            const loading = 'ografi-404-loading';
            const ready = 'ografi-404-ready';
            let watchdog;
            let image;
            const reveal = () => {
                clearTimeout(watchdog);
                if (image) {
                    image.removeEventListener('load', reveal);
                    image.removeEventListener('error', reveal);
                }
                if (!root.classList.contains(loading)) return;
                root.classList.remove(loading);
                root.classList.add(ready);
                setTimeout(() => root.classList.remove(ready), 220);
            };
            const waitForImage = () => {
                if (!root.classList.contains(loading)) return;
                image = document.querySelector('[data-404-skeleton] img');
                if (!image || image.complete) {
                    reveal();
                    return;
                }
                image.addEventListener('load', reveal, {once: true});
                image.addEventListener('error', reveal, {once: true});
                if (image.complete) reveal();
            };
            root.classList.add(loading);
            watchdog = setTimeout(reveal, 3000);
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', waitForImage, {once: true});
            } else {
                waitForImage();
            }
            window.addEventListener('pageshow', event => {
                if (event.persisted) reveal();
            });
        })();
    </script>
@endpush

@section('content')
    <section class="{{ !empty($redesign) ? 'kart bos' : 'card card-body empty-state' }}" data-404-skeleton>
        <span class="error-404-image" aria-hidden="true">
            <img src="{{ asset('assets/redesign/empty-404.svg') }}?v=2" alt="" width="96" height="96" decoding="async" draggable="false" aria-hidden="true" style="display:block;width:96px;height:auto;aspect-ratio:1;max-width:100%;object-fit:contain;">
        </span>
        <h1 style="margin:0;font-size:17px;font-weight:500;line-height:26px;color:var(--ink, inherit)">404</h1>
        <p>Aradığın sayfa bulunamadı.</p>
        <a class="{{ !empty($redesign) ? 'mavi' : 'btn btn-primary btn-md' }}" href="{{ route('posts.index') }}">Ana sayfaya dön</a>
    </section>
@endsection
