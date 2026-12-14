@extends('layouts.app')

@section('title', $page->meta_title ?: $page->title)
@php
    $pageAutoDescription = trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode((string) $page->content, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?? '');
@endphp
@section('description', $page->meta_description ?: ($pageAutoDescription !== '' ? \Illuminate\Support\Str::limit($pageAutoDescription, 157, '...') : $page->title.' — OgraFi hakkında bilgiler, topluluk politikaları ve site içerikleri.'))
@section('canonical', $page->canonical_url ?: route('pages.show', $page->slug))
@section('robots', ($page->robots_index ?? true) ? 'index,follow' : 'noindex,follow')
@section('og_type', 'website')
@push('head')
    @include('pages._skeleton')
    <script type="application/ld+json">
        {!! json_encode([
            '@@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $page->meta_title ?: $page->title,
            'description' => $page->meta_description ?: ($pageAutoDescription !== '' ? \Illuminate\Support\Str::limit($pageAutoDescription, 300, '') : $page->title),
            'url' => $page->canonical_url ?: route('pages.show', $page->slug),
            'inLanguage' => 'tr-TR',
            'datePublished' => ($page->published_at ?? $page->created_at)?->toAtomString(),
            'dateModified' => $page->updated_at?->toAtomString(),
            'breadcrumb' => ['@type' => 'BreadcrumbList', 'name' => $page->title.' – sayfa yolu', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => $brandName, 'item' => route('posts.index')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $page->title, 'item' => route('pages.show', $page->slug)],
            ]],
            'isPartOf' => ['@type' => 'WebSite', 'name' => $brandName, 'url' => route('posts.index')],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush
@if (filled($page->meta_keywords))
    @section('seo_keywords', $page->meta_keywords)
@endif
@if (filled($page->og_image))
    @section('seo_image', filter_var($page->og_image, FILTER_VALIDATE_URL) ? $page->og_image : \Illuminate\Support\Facades\Storage::disk('public')->url($page->og_image))
@endif

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/site-page-feedback.css') }}?v=2">
@endpush
@push('scripts')
    <script src="{{ asset('assets/js/site-page-feedback.js') }}?v=2" defer></script>
@endpush

@section('content')
    <article class="card card-body" data-site-page-skeleton>
        <h1>{{ $page->title }}</h1>

        <div class="editor">
            {!! $page->content !!}
        </div>

        <footer class="static__footer">
            <div class="static__counts">
                <span class="static__counts-item">
                    <x-repost-icon name="clock" size="14" />
                    <time datetime="{{ ($page->published_at ?? $page->created_at)->toAtomString() }}">{{ ($page->published_at ?? $page->created_at)->translatedFormat('d F Y') }}</time>
                </span>
                <span class="static__counts-item">
                    <x-repost-icon name="eye" size="14" />
                    {{ number_format($page->views ?? 0) }}
                </span>
            </div>
            <div class="site-feedback-actions">
            @if (auth()->check() && auth()->user()->is_admin)
                <a class="btn btn-sm btn-secondary" href="{{ \App\Filament\Resources\SitePages\SitePageResource::getUrl('edit', ['record' => $page]) }}">Düzenle</a>
            @endif
                @include('pages._feedback-trigger')
            </div>
        </footer>
        @include('pages._feedback-panel')
    </article>
@endsection
