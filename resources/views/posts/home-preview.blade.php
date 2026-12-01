<!doctype html>
<html lang="tr" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Ografi · Yeni ana sayfa</title>
@php($manifest = json_decode(@file_get_contents(public_path('build/manifest.json')) ?: '{}', true) ?: [])
@if(isset($manifest['resources/css/ui/flyonui.css'], $manifest['resources/js/ui/flyonui.js']))
    @vite(['resources/css/ui/flyonui.css', 'resources/js/ui/flyonui.js'])
@endif
@include('posts.preview.styles')
</head>
<body>
@php($previewChannels = \App\Models\Channel::query()->active()->orderBy('name')->limit(12)->get())
@php($previewUnread = auth()->user()->unreadNotifications()->count())
@include('posts.preview.header')
<div class="shell layout">
@include('posts.preview.sidebar')
<main class="feed layout__content">
@include('posts.preview.news-widget')
<div id="preview-posts">
@forelse($posts as $post)
@include('posts.preview.post')
@empty<section class="box">Henüz gösterilecek yazı bulunamadı.</section>@endforelse
</div>
<nav class="pagination" id="preview-pagination">@if($posts->previousPageUrl())<a href="{{ $posts->previousPageUrl() }}">Önceki</a>@endif @if($posts->nextPageUrl())<a data-next-page href="{{ $posts->nextPageUrl() }}">Daha fazla göster</a>@endif</nav>
<p id="preview-feed-status" role="status"></p>
</main>
@include('posts.preview.live-feed')
</div>
@include('posts.preview.mobile-menu')
@include('posts.preview.scripts')
</body></html>
