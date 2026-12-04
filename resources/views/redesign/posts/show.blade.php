@extends('layouts.app')

@section('r6', '1')

@section('title', $post->title)
@section('description', $post->meta_description ?: $post->excerpt)

@section('canonical', route('posts.show', $post))
@section('og_type', 'article')
@php $postSeoImage = $post->socialPreviewImageUrl(); @endphp
@if ($postSeoImage)
    @section('seo_image', $postSeoImage)
@endif

@push('head')
    @if (str_contains((string) $post->body, 'interactiveMedia'))
        <link rel="stylesheet" href="{{ asset('assets/css/post-interactive-media.css') }}?v=15">
        <script defer src="{{ asset('assets/js/post-interactive-media.js') }}?v=22"></script>
    @endif
    <style>
        /* Article-only contents panel using Repost's existing theme palette. */
        .post-toc{box-sizing:border-box;width:100%;min-width:0;margin:16px 0 20px;border:1px solid var(--border-color);border-radius:16px;background:var(--gray-100);color:var(--text-color);}
        .post-toc__summary{display:flex;align-items:center;gap:8px;min-height:48px;padding:12px 20px;list-style:none;cursor:pointer;user-select:none;font-size:.9rem;line-height:1.4;}
        .post-toc__summary::-webkit-details-marker{display:none;}
        .post-toc__summary::marker{content:"";}
        .post-toc__summary strong{color:var(--title-color);font-weight:700;}
        .post-toc__count{color:var(--color-gray);font-size:.8rem;}
        .post-toc__icon,.post-toc__chevron{display:block;flex:none;color:var(--color-gray);}
        .post-toc__chevron{margin-inline-start:auto;transition:transform .18s ease;}
        .post-toc[open] .post-toc__chevron{transform:rotate(180deg);}
        .post-toc__summary:focus-visible,.post-toc__link:focus-visible{outline:2px solid var(--color-primary);outline-offset:-2px;border-radius:8px;}
        .post-toc__list{list-style:none;margin:0;padding:6px 12px 12px;max-height:min(420px,55vh);overflow-y:auto;overscroll-behavior-y:contain;}
        .post-toc__link{display:block;padding:7px 12px 7px calc(12px + var(--toc-indent,0)*14px);border-radius:8px;color:var(--text-color);font-size:.9rem;line-height:1.5;overflow-wrap:anywhere;}
        .post-toc__link:hover{background:var(--gray-150);color:var(--color-primary);}
        .post-toc-heading{scroll-margin-top:calc(var(--header-height,70px) + var(--ografi-install-banner-height,0px) + 18px);}
        @media(max-width:480px){.post-toc__summary{padding-inline:14px;}.post-toc__list{padding-inline:6px;}}
        @media(prefers-reduced-motion:reduce){.post-toc__chevron{transition:none;}}
        .similar-posts{display:block;width:100%;max-width:none;margin:24px 0 0;padding:0;background:transparent;border:0;box-shadow:none;border-radius:0}
        .similar-posts__grid{display:flex;flex-direction:column;gap:14px;width:100%;min-width:0}
        .similar-posts__grid>.card.post{width:100%;max-width:none;min-width:0;margin:0}
        .editorjs-content :is(b,strong){font-weight:700;}
        .editorjs-content :is(i,em){font-style:italic;}
        .editorjs-content u{text-decoration:underline;}
        .editorjs-content :is(s,strike,del){text-decoration:line-through;}
        .editorjs-content mark{background:#fff0a3;color:#202633;}
        .editorjs-content code.inline-code{background:#f0f3f7;border-radius:4px;padding:1px 4px;}
        .editorjs-content a:not([data-fancybox]){text-decoration:underline;}
        .editorjs-content .post-inline-gallery{display:grid;gap:12px;margin:16px 0;clear:both;}
        .editorjs-content .post-inline-gallery figure{margin:0;min-width:0;}
        .editorjs-content .post-inline-gallery a{display:block;}
        .editorjs-content .post-inline-gallery img{display:block;width:100%;height:auto;max-height:650px;object-fit:contain;border-radius:12px;}
    </style>

    <meta property="article:published_time" content="{{ $post->published_at?->toAtomString() }}">
    <meta property="article:modified_time" content="{{ $post->updated_at?->toAtomString() }}">
    @if ($post->user)
        <meta property="article:author" content="{{ $post->user->displayName() }}">
    @endif
    @if ($post->channel)
        <meta property="article:section" content="{{ $post->channel->name }}">
    @endif
    <script type="application/ld+json">
        {!! json_encode([
            '@@context' => 'https://schema.org',
            '@type' => 'Article',
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => route('posts.show', $post)],
            'headline' => $post->title,
            'description' => \Illuminate\Support\Str::limit(trim(strip_tags($post->meta_description ?: $post->excerpt)), 300, ''),
            'datePublished' => $post->published_at?->toAtomString(),
            'dateModified' => ($post->updated_at ?: $post->published_at)?->toAtomString(),
            'author' => $post->user ? ['@type' => 'Person', 'name' => $post->user->displayName(), 'url' => route('profiles.show', $post->user)] : ['@type' => 'Organization', 'name' => 'OgraFi'],
            'publisher' => ['@type' => 'Organization', 'name' => 'OgraFi', 'url' => url('/')],
            'image' => $postSeoImage ? [$postSeoImage] : [asset('assets/img/meta/logo.svg')],
            'articleSection' => $post->channel?->name,
            'inLanguage' => 'tr-TR',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush


@section('content')
    @php
        \App\Support\ViewerState::prime(collect([$post->id])->merge($similarPosts->pluck('id')));
        $r6AllComments = $post->comments->flatMap(fn ($c) => collect([$c])->merge($c->replies));
        $r6CommentReactions = \App\Support\Reactions::forComments($r6AllComments->pluck('id'));
        $r6MyCommentReactions = auth()->check()
            ? \App\Models\CommentReaction::query()->whereIn('comment_id', $r6AllComments->pluck('id'))->where('user_id', auth()->id())->get()
                ->mapWithKeys(fn ($r) => [$r->comment_id => \App\Support\Reactions::display($r->emoji)])->all()
            : [];
    @endphp
    <article class="kart makale" data-post-id="{{ $post->id }}">
        @include('posts._author', ['post' => $post, 'r6Menu' => true])

        <h1>{{ $post->title }}</h1>

        @php
            $editorContent = json_decode($post->body, true);
            $hasInteractive3d = collect(data_get($editorContent, 'blocks', []))
                ->contains(fn ($block) => data_get($block, 'type') === 'interactiveMedia');
        @endphp
        @if ((! $hasInteractive3d && $post->coverImageUrl()) || filled($post->video_url) || filled($post->video_path))
            @include('posts._media', ['post' => $post, 'coverOnly' => true, 'hideCover' => $hasInteractive3d])
        @endif

        @php
                $editorBlocks = is_array($editorContent) && isset($editorContent['blocks']) && is_array($editorContent['blocks']) ? array_values(array_filter(
                    $editorContent['blocks'],
                    fn ($block) => ! str_starts_with(
                        trim((string) data_get($block, 'data.text', '')),
                        'Bu içerik RSS kaynağından alınmıştır. Kaynak:'
                    )
                )) : null;
                $imageMap = array_filter($post->galleryImageMap(), fn ($url) => $url !== $post->coverImageUrl());
                $positionedPaths = collect($editorBlocks ?? [])->filter(fn ($block) => ($block['type'] ?? '') === 'postImage')
                    ->map(fn ($block) => data_get($block, 'data.path'))->filter(fn ($path) => is_string($path))->all();
                $inlineGalleryUrls = array_values(array_unique(array_diff_key($imageMap, array_flip($positionedPaths))));
                $galleryHasPosition = collect($editorBlocks ?? [])->contains(fn ($block) => in_array($block['type'] ?? '', ['postGallery', 'postImage'], true));
                $inlineGalleryShown = false;
                $renderedImageUrls = [];
                $tocHeadings = [];
                foreach (($post->show_toc ? ($editorBlocks ?? []) : []) as $index => $block) {
                    if (! is_array($block) || ! in_array($block['type'] ?? '', ['header', 'paragraph'], true)) continue;
                    $headingHtml = \App\Support\EditorInlineHtml::render(data_get($block, 'data.text', ''));
                    $isHeader = $block['type'] === 'header';
                    // Legacy articles sometimes use a separate fully bold paragraph as a subheading.
                    if (! $isHeader && ! preg_match('~^\s*<(b|strong)>(?:(?!<br\b).)*</\1>\s*$~isu', $headingHtml)) continue;
                    $headingText = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_ireplace('<br>', ' ', $headingHtml)), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
                    if ($headingText === '') continue;
                    if (! $isHeader && (mb_strlen($headingText) > 100 || preg_match('/[.!?…]$/u', $headingText))) continue;
                    $tocHeadings[$index] = [
                        'id' => 'post-'.$post->id.'-heading-'.($index + 1),
                        'text' => $headingText,
                        'level' => $isHeader ? min(4, max(2, (int) data_get($block, 'data.level', 2))) : 2,
                    ];
                }
            @endphp
        @if ($tocHeadings !== [])
            <details class="post-toc" data-post-toc>
                <summary class="post-toc__summary">
                    <svg class="post-toc__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11M4 6h.1M4 12h.1M4 18h.1"/></svg>
                    <strong>İçindekiler</strong>
                    <span class="post-toc__count">({{ count($tocHeadings) }} başlık)</span>
                    <x-repost-icon name="chevron-down" size="16" class="post-toc__chevron" />
                </summary>
                <nav aria-label="Yazının içindekiler listesi">
                    <ul class="post-toc__list">
                        @foreach ($tocHeadings as $heading)
                            <li><a class="post-toc__link" style="--toc-indent:{{ $heading['level'] - 2 }}" href="#{{ $heading['id'] }}">{{ $heading['text'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            </details>
        @endif
        <section class="metin editor editorjs-content">
            @if ($editorBlocks !== null)
                @foreach ($editorBlocks as $blockIndex => $block)
                    @php $blockData = $block['data'] ?? []; @endphp
                    @switch($block['type'] ?? '')
                        @case('header')
                            <h{{ min(4, max(2, (int) ($blockData['level'] ?? 2))) }} @if(isset($tocHeadings[$blockIndex])) id="{{ $tocHeadings[$blockIndex]['id'] }}" class="post-toc-heading" @endif>{!! \App\Support\EditorInlineHtml::render($blockData['text'] ?? '') !!}</h{{ min(4, max(2, (int) ($blockData['level'] ?? 2))) }}>
                            @break
                        @case('paragraph')
                            @if (filled($blockData['text'] ?? ''))@if(isset($tocHeadings[$blockIndex]))<p id="{{ $tocHeadings[$blockIndex]['id'] }}" class="post-toc-heading">@else<p>@endif{!! \App\Support\EditorInlineHtml::render($blockData['text']) !!}</p>@endif
                            @if (! $galleryHasPosition && ! $inlineGalleryShown && filled($blockData['text'] ?? ''))
                                @include('posts._inline-gallery', ['urls' => $inlineGalleryUrls, 'post' => $post])
                                @php $inlineGalleryShown = true; @endphp
                            @endif
                            @break
                        @case('postImage')
                            @php
                                $imagePath = $blockData['path'] ?? null;
                                $imageUrl = is_string($imagePath) ? ($imageMap[$imagePath] ?? null) : null;
                            @endphp
                            @if ($imageUrl && ! in_array($imageUrl, $renderedImageUrls, true))
                                @include('posts._inline-gallery', ['urls' => [$imageUrl], 'post' => $post])
                                @php $renderedImageUrls[] = $imageUrl; @endphp
                            @endif
                            @break
                        @case('postGallery')
                            @if (! $inlineGalleryShown)
                                @include('posts._inline-gallery', ['urls' => $inlineGalleryUrls, 'post' => $post])
                                @php $inlineGalleryShown = true; @endphp
                            @endif
                            @break
                        @case('list')
                            @php
                                $listStyle = $blockData['style'] ?? 'unordered';
                                $listTag = $listStyle === 'ordered' ? 'ol' : 'ul';
                            @endphp
                            @if ($listStyle === 'checklist')
                                <ul style="list-style:none;padding-inline-start:0">
                                    @foreach (($blockData['items'] ?? []) as $item)
                                        <li style="display:flex;align-items:baseline;gap:8px">
                                            <span role="img" aria-label="{{ data_get($item, 'meta.checked', false) ? 'Tamamlandı' : 'Tamamlanmadı' }}" style="flex-shrink:0">{{ data_get($item, 'meta.checked', false) ? '☑' : '☐' }}</span>
                                            <span>{!! \App\Support\EditorInlineHtml::render(is_array($item) ? ($item['content'] ?? '') : $item) !!}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <{{ $listTag }}>
                                    @foreach (($blockData['items'] ?? []) as $item)
                                        <li>{!! \App\Support\EditorInlineHtml::render(is_array($item) ? ($item['content'] ?? '') : $item) !!}</li>
                                    @endforeach
                                </{{ $listTag }}>
                            @endif
                            @break
                        @case('quote')
                            <blockquote><p>{!! \App\Support\EditorInlineHtml::render($blockData['text'] ?? '') !!}</p>@if (filled($blockData['caption'] ?? ''))<cite>{!! \App\Support\EditorInlineHtml::render($blockData['caption']) !!}</cite>@endif</blockquote>
                            @break
                        @case('code')
                            <pre><code>{{ $blockData['code'] ?? '' }}</code></pre>
                            @break
                        @case('interactiveMedia')
                            @if (in_array($blockData['preset'] ?? null, ['moon', 'sun', 'mars', 'jupiter', 'blackhole'], true))
                                @include('posts._interactive-media-moon', ['interactivePreset' => $blockData['preset']])
                            @endif
                            @break
                        @case('embed')
                            @php
                                $embedSource = $blockData['source'] ?? '';
                                $embedHost = strtolower(parse_url($embedSource, PHP_URL_HOST) ?: '');
                                $safeEmbedUrl = null;
                                if (in_array($embedHost, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be'], true)) {
                                    preg_match('~(?:v=|youtu\\.be/|shorts/)([a-zA-Z0-9_-]{11})~', $embedSource, $match);
                                    if (!empty($match[1])) $safeEmbedUrl = 'https://www.youtube-nocookie.com/embed/'.$match[1];
                                } elseif (in_array($embedHost, ['facebook.com', 'www.facebook.com', 'm.facebook.com'], true)) {
                                    $safeEmbedUrl = 'https://www.facebook.com/plugins/video.php?href='.urlencode($embedSource).'&show_text=0';
                                } elseif (in_array($embedHost, ['x.com', 'www.x.com', 'twitter.com', 'www.twitter.com'], true)) {
                                    if (preg_match('~/status/(\\d+)~', $embedSource, $match)) $safeEmbedUrl = 'https://platform.twitter.com/embed/Tweet.html?id='.$match[1];
                                } elseif (in_array($embedHost, ['instagram.com', 'www.instagram.com'], true)) {
                                    if (preg_match('~/(?:p|reel|tv)/([a-zA-Z0-9_-]+)~', $embedSource, $match)) $safeEmbedUrl = 'https://www.instagram.com/p/'.$match[1].'/embed';
                                } elseif (in_array($embedHost, ['tiktok.com', 'www.tiktok.com', 'vm.tiktok.com'], true)) {
                                    if (preg_match('~/video/(\\d+)~', $embedSource, $match)) $safeEmbedUrl = 'https://www.tiktok.com/embed/v2/'.$match[1];
                                } elseif (in_array($embedHost, ['reddit.com', 'www.reddit.com', 'old.reddit.com'], true)) {
                                    if (preg_match('~(/r/[^/]+/comments/[^/]+)~', $embedSource, $match)) $safeEmbedUrl = 'https://www.redditmedia.com'.$match[1].'/embed';
                                }
                            @endphp
                            @if ($safeEmbedUrl)
                                <div class="post-embedded-video">
                                    <iframe src="{{ $safeEmbedUrl }}" title="Gömülü video" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                                </div>
                            @endif
                            @break
                        @case('delimiter')
                            <hr>
                            @break
                        @case('table')
                            <div class="editorjs-table-wrap"><table>
                                @foreach (($blockData['content'] ?? []) as $row)
                                    <tr>@foreach ($row as $cell)<td>{!! \App\Support\EditorInlineHtml::render($cell) !!}</td>@endforeach</tr>
                                @endforeach
                            </table></div>
                            @break
                    @endswitch
                @endforeach
            @else
                @foreach (preg_split('/\\R{2,}/', trim($post->body)) ?: [] as $paragraph)
                    @if (filled($paragraph) && ! str_starts_with(trim($paragraph), 'Bu içerik RSS kaynağından alınmıştır. Kaynak:'))
                        <p>{!! nl2br(e($paragraph)) !!}</p>
                        @if (! $inlineGalleryShown)
                            @include('posts._inline-gallery', ['urls' => $inlineGalleryUrls, 'post' => $post])
                            @php $inlineGalleryShown = true; @endphp
                        @endif
                    @endif
                @endforeach
            @endif
            @unless ($inlineGalleryShown)
                @include('posts._inline-gallery', ['urls' => $inlineGalleryUrls, 'post' => $post])
            @endunless
        </section>

        @if ($post->quoted_post_id)
            @include('posts._quoted-post', ['source' => $post->visibleQuotedPost()])
        @endif

        @php
            $source = trim((string) ($post->content_source ?? ''));
            if ($source === '') $source = trim((string) ($rssItem?->link ?? ''));
            $sourceUrl = filter_var($source, FILTER_VALIDATE_URL)
                && in_array(strtolower((string) parse_url($source, PHP_URL_SCHEME)), ['http', 'https'], true)
                && ! preg_match('/[\x00-\x20\x7f\\\\]/', $source)
                ? $source : null;
            $sourceHost = $sourceUrl ? parse_url($sourceUrl, PHP_URL_HOST) : null;
            $sourceLabel = $sourceHost ? preg_replace('/^www\./i', '', $sourceHost) : $source;
        @endphp
        @if ($source !== '')
            @if ($sourceUrl)
                <a class="kaynak post-source-card" href="{{ $sourceUrl }}" target="_blank" rel="nofollow noopener noreferrer" aria-label="İçerik kaynağı: {{ $sourceLabel }}"><x-redesign.icon name="link" />{{ $sourceLabel }}<span>Kaynak<x-redesign.icon name="external-link" /></span></a>
            @else
                <div class="kaynak post-source-card" aria-label="İçerik kaynağı"><x-redesign.icon name="link" />{{ $sourceLabel }}<span>Kaynak</span></div>
            @endif
        @endif

        @if ($post->tagRecords->isNotEmpty())
            <div class="etiketler">
                @foreach ($post->tagRecords as $tag)
                    <a href="{{ route('tags.show', ['tag' => $tag->slug]) }}">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @elseif ($post->tags)
            <div class="etiketler">
                @foreach ($post->tags as $tag)
                    <a href="{{ route('tags.show', ['tag' => \Illuminate\Support\Str::slug($tag)]) }}">#{{ $tag }}</a>
                @endforeach
            </div>
        @endif

        @include('posts._reactions', ['post' => $post])
        @include('posts._interactions', ['post' => $post, 'showPostStatistics' => true])
    </article>

    <section class="kart yorumlar" id="comments">
        <h3>Yorumlar <span class="say-y">{{ number_format($post->comments_count, 0, ',', '.') }}</span></h3>
        @if ($errors->any())
            <div class="durum-m hata" role="alert"><x-redesign.icon name="circle-alert" /><div>@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div></div>
        @endif
        @php
            $r6YorumIzni = \App\Support\CommentPolicy::allows(auth()->user(), $post);
        @endphp
        @auth
            @unless ($r6YorumIzni)
                {{-- Ayarlar > Blog ayarları > Yorumlar: yazar yorumları kapattı ya da yalnız takipçilerine açtı. --}}
                <p class="yaz-kutu kapali"><x-redesign.icon name="message-circle-off" />{{ \App\Support\CommentPolicy::reason($post) ?? 'Bu yazıya yorum yapamazsın.' }}</p>
            @else
            {{-- dtf gibi tek alan: yazdıkça büyür; içinde görsel, GIF ve @ düğmeleri; yazı ya da ek olunca yuvarlak gönder düğmesi.
                 Görseller sitenin kendi yorum eki alanına (images[], en çok 3) gider; GIF, mesajlardaki GIF aramasından seçilip
                 aynı alana eklenir (redesign.js, "yorum alanı"). --}}
            <form class="yorum-formu" action="{{ route('posts.comments.store', $post) }}" method="POST" enctype="multipart/form-data" data-r6-yorum-formu>
                @csrf
                <input type="hidden" name="parent_id" value="{{ $replyTo?->id }}">
                @if ($replyTo)
                    <p class="yanit-bilgi"><x-redesign.icon name="corner-down-right" />{{ $replyTo->user?->displayName() ?? 'OgraFi kullanıcısı' }} kullanıcısına yanıt yazıyorsunuz. <a href="{{ route('posts.show', $post) }}#comments">Vazgeç</a></p>
                @endif
                <div class="yorum-alan">
                    <textarea id="comment-body" name="body" rows="1" maxlength="5000" placeholder="Yorum yaz…" aria-label="Yorum yaz">{{ old('body') }}</textarea>
                    <div class="yorum-ekler" data-r6-yorum-ekler hidden></div>
                    <div class="yorum-dug">
                        <button type="button" class="ydug" data-comment-images-trigger aria-label="Görsel ekle" title="Görsel ekle"><x-redesign.icon name="image" /></button>
                        <button type="button" class="ydug gif" data-r6-gif-ac aria-label="GIF ekle" title="GIF ekle" aria-expanded="false"><span aria-hidden="true">GIF</span></button>
                        <button type="button" class="ydug" data-r6-anma aria-label="Birinden bahset" title="Birinden bahset: @kullanıcıadı"><x-redesign.icon name="at-sign" /></button>
                        <button type="submit" class="gonder-y" aria-label="Gönder" title="Gönder"><x-redesign.icon name="arrow-up" /></button>
                    </div>
                </div>
                <input id="comment-images" type="file" name="images[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple hidden>
                <span class="sr" data-comment-images-selection aria-live="polite"></span>
                <div class="ygif-k" data-r6-gif-panel data-ara="{{ route('messenger.gifs.search') }}" hidden>
                    <label class="girdi"><x-redesign.icon name="search" /><input type="search" placeholder="GIF ara…" aria-label="GIF ara" autocomplete="off" data-r6-gif-ara></label>
                    <div class="ygif-s" data-r6-gif-sonuc><p class="bilgi">GIF aramak için yazın.</p></div>
                </div>
            </form>
            @endunless
        @else
            {{-- giriş yapmamış ziyaretçiye de aynı alan; dokununca giriş sayfası --}}
            <a class="yorum-alan misafir" href="{{ route('login') }}" aria-label="Yorum yazmak için giriş yap">
                <span class="yer">Yorum yaz…</span>
                <span class="yorum-dug" aria-hidden="true"><span class="ydug"><x-redesign.icon name="image" /></span><span class="ydug gif"><span>GIF</span></span><span class="ydug"><x-redesign.icon name="at-sign" /></span></span>
            </a>
        @endauth
        <div class="yorum-liste comments-tree-list">
            @forelse ($post->comments as $comment)
                @include('posts._comment', ['comment' => $comment, 'post' => $post])
            @empty
                <div class="bos" style="padding:28px 0 12px"><x-redesign.icon name="messages-square" /><b>Henüz yorum yok</b><p>İlk yorumu sen yaz.</p></div>
            @endforelse
        </div>
        @if (auth()->user()?->is_admin)
            <form class="mod-b" id="comment-moderation-form" action="{{ route('posts.comments.moderate', $post) }}" method="POST" style="margin:12px -20px -20px;border-radius:0 0 var(--r-card) var(--r-card)">
                @csrf
                <label for="post-comments-action">Seçili yorumlar:</label>
                <span class="girdi"><select id="post-comments-action" name="action" required><option value="">İşlem seç</option><option value="delete">Sil</option></select><x-redesign.icon name="chevron-down" class="ok" /></span>
                <button class="mavi sag-d" type="submit">Uygula</button>
            </form>
        @endif
    </section>

    @if ($similarPosts->isNotEmpty())
        <section class="similar-posts" aria-labelledby="r6-benzer">
            <h2 class="bolum-bas" id="r6-benzer">Benzer yazılar</h2>
            <div class="similar-posts__grid">
                @foreach ($similarPosts as $similarPost)
                    @include('posts._card', ['post' => $similarPost])
                @endforeach
            </div>
        </section>
    @endif

    @php
        $statisticsLikes = (int) $post->likes_count;
        $statisticsDislikes = (int) $post->dislikes_count;
        $statisticsDate = $post->published_at ?? $post->created_at;
        $statistics = [
            'views' => ['Görüntülenme', (int) $post->views],
            'comments' => ['Yorumlar', (int) $post->comments_count],
            'ratings' => ['Değerlendirme', $statisticsLikes + $statisticsDislikes],
            'likes' => ['Beğeniler', $statisticsLikes],
            'dislikes' => ['Beğenmeme', $statisticsDislikes],
            'score' => ['Toplam puan', $statisticsLikes - $statisticsDislikes],
        ];
    @endphp
    <dialog id="post-statistics-dialog" class="post-statistics-dialog" aria-labelledby="post-statistics-title" aria-describedby="post-statistics-heading">
        <div class="post-statistics__header">
            <div>
                <h2 id="post-statistics-title">Gönderi istatistikleri</h2>
                <p id="post-statistics-heading">{{ $post->title }}</p>
            </div>
            <button class="post-statistics__close" type="button" data-post-statistics-close aria-label="İstatistik penceresini kapat" autofocus>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>
        <dl class="post-statistics__grid">
            @foreach ($statistics as $key => [$label, $value])
                <div class="post-statistics__tile">
                    <dt>{{ $label }}</dt>
                    <dd data-post-stat="{{ $key }}">{{ number_format($value, 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>
        <dl class="post-statistics__details">
            <div class="post-statistics__row">
                <dt>Yazar</dt>
                <dd>
                    @if ($post->user)
                        <a href="{{ route('profiles.show', $post->user) }}" class="post-statistics__author">{{ $post->user->displayName() }}</a>
                        @if ($post->user->hasVerifiedCompanyBadge())<x-company-verified-badge size="14" />@endif
                        @if ($post->user->hasVerifiedBadge())<span class="verify" role="img" aria-label="Doğrulanmış hesap"><x-repost-icon name="verify" size="14" /></span>@endif
                    @else
                        Repost yazarı
                    @endif
                </dd>
            </div>
            <div class="post-statistics__row">
                <dt>Tarih</dt>
                <dd><time datetime="{{ $statisticsDate->toAtomString() }}">{{ $statisticsDate->copy()->locale('tr')->translatedFormat('j F Y') }}</time></dd>
            </div>
        </dl>
    </dialog>
    <style>
        .post-statistics-trigger:hover,.post-statistics-trigger:focus-visible,.post-statistics-trigger[aria-expanded="true"]{color:var(--color-primary,#1769ff);background:var(--content-item-hover-bg,#f4f7fb)}
        .post-statistics-dialog{position:fixed;inset:0;margin:auto;box-sizing:border-box;width:min(356px,calc(100% - 32px));max-width:none;max-height:calc(100% - 32px);overflow:auto;padding:20px 18px 16px;border:0;border-radius:20px;background:var(--card-bg,#fff);color:var(--text-color,#212529);box-shadow:0 16px 48px rgba(15,23,42,.15);font:inherit;text-align:start}
        .post-statistics-dialog:not([open]){display:none}
        .post-statistics-dialog::backdrop{background:rgba(30,41,59,.48);backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px)}
        html:has(.post-statistics-dialog[open]){overflow:hidden}
        .post-statistics__header{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:18px}
        .post-statistics__header>div{min-width:0;flex:1}
        #post-statistics-title{margin:0 0 6px;font-size:12px;font-weight:600;line-height:1.3;color:var(--color-gray,#64748b)}
        #post-statistics-heading{margin:0;font-size:17px;font-weight:700;line-height:1.3;color:var(--title-color,#111);overflow-wrap:anywhere}
        .post-statistics__close{flex:0 0 32px;display:grid;place-items:center;width:32px;height:32px;margin:-6px -4px 0 0;padding:0;border:0;border-radius:50%;background:var(--gray-200,#e7ebef);color:var(--color-gray,#64748b);cursor:pointer}
        .post-statistics__close:hover{color:var(--color-primary,#1769ff)}
        .post-statistics__close:focus-visible,.post-statistics__author:focus-visible{outline:2px solid var(--color-primary,#1769ff);outline-offset:2px}
        .post-statistics__grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0 0 14px;padding:0}
        .post-statistics__tile{min-width:0;min-height:58px;padding:9px 10px;border-radius:14px;background:var(--gray-100,#f7f9fd);box-sizing:border-box}
        [data-theme="dark"] .post-statistics__tile{background:var(--gray-200,#232833)}
        .post-statistics__tile dt{margin:0 0 3px;color:var(--color-gray,#64748b);font-size:11px;font-weight:400;line-height:1.3;overflow-wrap:anywhere}
        .post-statistics__tile dd{margin:0;color:var(--title-color,#111);font-size:18px;font-weight:700;line-height:1.2;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
        .post-statistics__details{margin:0;padding:0}
        .post-statistics__row{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:46px;padding:12px 0;border-top:1px solid var(--border-color,#e7ebef);box-sizing:border-box}
        .post-statistics__row dt{flex:none;margin:0;color:var(--color-gray,#64748b);font-size:13px;font-weight:400}
        .post-statistics__row dd{display:flex;justify-content:flex-end;align-items:center;gap:4px;min-width:0;margin:0;font-size:12px;text-align:end;overflow-wrap:anywhere}
        .post-statistics__row dd .verify{flex:none}
        .post-statistics__author{min-width:0;color:var(--color-primary,#1769ff);text-decoration:none}
        @media(max-width:340px){.post-statistics-dialog{padding:16px 12px}.post-statistics__grid{gap:6px}.post-statistics__tile{padding:8px 6px}.post-statistics__tile dd{font-size:16px}}
    </style>
    <script>
        (() => {
            const dialog = document.getElementById('post-statistics-dialog');
            const opener = document.querySelector('[data-post-statistics-open]');
            if (!dialog || !opener) return;
            const closer = dialog.querySelector('[data-post-statistics-close]');
            opener.setAttribute('aria-expanded', 'false');
            opener.addEventListener('click', () => {
                if (dialog.open) return;
                dialog.showModal();
                opener.setAttribute('aria-expanded', 'true');
            });
            closer.addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target !== dialog) return;
                const bounds = dialog.getBoundingClientRect();
                if (event.clientX < bounds.left || event.clientX > bounds.right ||
                    event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
            });
            dialog.addEventListener('close', () => {
                opener.setAttribute('aria-expanded', 'false');
                opener.focus({preventScroll: true});
            });
        })();
    </script>

    <dialog id="post-report-dialog" aria-labelledby="post-report-title" class="r6-report-dialog">
        <div class="r6-report-head">
            <h2 id="post-report-title">Yazıyı bildir</h2>
            <button type="button" data-post-report-close aria-label="Pencereyi kapat" class="r6-report-close"><x-redesign.icon name="x" /></button>
        </div>
        @auth
            <form method="POST" action="{{ route('posts.report', $post) }}" class="r6-report-body">
                @csrf
                <p class="r6-report-intro">Bu yazının topluluk kurallarını ihlal ettiğini düşünüyorsan nedenini seçerek yönetime bildirebilirsin.</p>
                <label for="post-report-reason" class="r6-report-label">Bildirim nedeni</label>
                <input type="hidden" id="post-report-reason" name="reason" value="">
                <div class="post-report-select" data-report-select>
                    <button type="button" class="post-report-select__trigger" aria-haspopup="listbox" aria-expanded="false" data-report-select-trigger>
                        <span data-report-select-label>Bir neden seç</span>
                        <svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="m5 7.5 5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <div class="post-report-select__menu" role="listbox" aria-label="Bildirim nedeni" hidden>
                        <button type="button" role="option" data-value="spam">Spam veya reklam</button>
                        <button type="button" role="option" data-value="misinformation">Yanlış veya yanıltıcı bilgi</button>
                        <button type="button" role="option" data-value="harassment">Hakaret veya taciz</button>
                        <button type="button" role="option" data-value="copyright">Telif hakkı ihlali</button>
                        <button type="button" role="option" data-value="inappropriate">Uygunsuz içerik</button>
                        <button type="button" role="option" data-value="other">Diğer</button>
                    </div>
                    <p class="post-report-select__error" data-report-select-error hidden>Lütfen bir bildirim nedeni seç.</p>
                </div>
                <label for="post-report-details" class="r6-report-label r6-report-details-label">Açıklama (isteğe bağlı)</label>
                <textarea id="post-report-details" name="details" rows="4" maxlength="2000" placeholder="Bildiriminle ilgili ek bilgi yazabilirsin..." class="r6-report-textarea"></textarea>
                <div class="r6-report-footer">
                    <button type="button" data-post-report-close class="r6-report-cancel">Vazgeç</button>
                    <button type="submit" class="r6-report-submit">Bildirimi gönder</button>
                </div>
            </form>
        @else
            <div class="r6-report-body r6-report-guest">
                <span class="r6-report-guest-icon" aria-hidden="true"><x-redesign.icon name="flag" /></span>
                <h3>Giriş yapman gerekiyor</h3>
                <p>Bu yazıyı bildirmek için hesabına giriş yap.</p>
                <a class="r6-report-submit" href="{{ route('login') }}">Giriş yap</a>
                <button type="button" data-post-report-close class="r6-report-guest-cancel">Vazgeç</button>
            </div>
        @endauth
    </dialog>
    <style>
        /* "⋯" menüsü öteki menülerle aynı (.menu-k: yazı 15/22, simge 20 px ve yazıyla ortalı); burada yalnız yeri */
        .post-actions-menu{position:relative;display:inline-flex;flex:none}
        .post-actions-menu__list{top:calc(100% + 6px);right:0;left:auto;width:240px;margin:0;list-style:none}
        .post-actions-menu__list[hidden]{display:none!important}
        .post-actions-menu__list li{display:block;margin:0;padding:0}
        #post-report-dialog::backdrop{background:rgba(15,23,42,.55)}
        #post-report-dialog .post-report-trigger{cursor:pointer}
        .post-report-select{position:relative;width:100%}
        .post-report-select__trigger{display:flex;align-items:center;justify-content:space-between;gap:12px;width:100%;min-height:46px;padding:0 13px;border:1px solid #d7dee8;border-radius:9px;background:#fff;color:#172033;text-align:left;font:inherit;cursor:pointer;transition:border-color .15s,box-shadow .15s}
        .post-report-select__trigger:hover,.post-report-select.is-open .post-report-select__trigger{border-color:#2563eb}
        .post-report-select__trigger:focus-visible{outline:3px solid rgba(37,99,235,.15);outline-offset:1px}
        .post-report-select__trigger svg{flex:none;color:#64748b;transition:transform .15s}
        .post-report-select.is-open .post-report-select__trigger svg{transform:rotate(180deg)}
        .post-report-select__menu{position:absolute;z-index:20;top:calc(100% + 6px);left:0;right:0;padding:5px;border:1px solid #e2e8f0;border-radius:10px;background:#fff;box-shadow:0 12px 30px rgba(15,23,42,.12)}
        .post-report-select__menu[hidden]{display:none}
        .post-report-select__menu button{display:block;width:100%;padding:10px 11px;border:0;border-radius:7px;background:transparent;color:#263247;text-align:left;font:inherit;cursor:pointer}
        .post-report-select__menu button:hover,.post-report-select__menu button:focus-visible{outline:0;background:#eff6ff;color:#1d4ed8}
        .post-report-select__menu button[aria-selected="true"]{background:#eff6ff;color:#1d4ed8;font-weight:600}
        .post-report-select__error{margin:6px 0 0;color:#dc2626;font-size:12px}
        #post-report-dialog textarea:focus{outline:0;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.12)}
        #post-report-dialog{box-sizing:border-box;position:fixed;inset:0;margin:auto;width:min(420px,calc(100vw - 28px));max-height:calc(100dvh - 28px);padding:0;border:1px solid var(--line,#e5e7eb);border-radius:18px;background:var(--card,#fff);color:var(--ink,#172033);box-shadow:0 16px 60px #0003;overflow:auto}
        #post-report-dialog::backdrop{background:#0f172a66;backdrop-filter:blur(4px)}
        #post-report-dialog *{box-sizing:border-box}
        #post-report-dialog .r6-report-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;border-bottom:1px solid var(--line)}
        #post-report-title{margin:0;font:650 17px/24px var(--font,inherit)}
        #post-report-dialog .r6-report-close{display:grid;place-items:center;width:32px;height:32px;border-radius:50%;background:var(--chip);color:var(--muted);flex:none}
        #post-report-dialog .r6-report-close svg{width:17px;height:17px}
        #post-report-dialog .r6-report-body{padding:16px}
        #post-report-dialog .r6-report-guest{display:flex;flex-direction:column;align-items:center;text-align:center;padding:20px 18px 14px;gap:0}
        #post-report-dialog .r6-report-guest-icon{display:grid;place-items:center;width:44px;height:44px;border-radius:14px;background:var(--chip);color:var(--muted);margin-bottom:12px}
        #post-report-dialog .r6-report-guest-icon svg{width:22px;height:22px}
        #post-report-dialog .r6-report-guest h3{font-size:16px;line-height:22px;font-weight:600;margin:0 0 6px}
        #post-report-dialog .r6-report-guest p{font-size:13px;line-height:19px;color:var(--muted);margin:0 0 18px;max-width:260px}
        #post-report-dialog .r6-report-guest .r6-report-submit{width:100%;min-height:42px}
        #post-report-dialog .r6-report-guest-cancel{min-height:38px;margin-top:4px;padding:8px 16px;font-size:13px;color:var(--muted);text-align:center}
        #post-report-dialog .r6-report-intro{margin:0 0 16px;font-size:13px;line-height:1.55;color:var(--muted)}
        #post-report-dialog .r6-report-label{display:block;font-size:14px;font-weight:600;margin:0 0 7px}
        #post-report-dialog .r6-report-details-label{margin-top:16px}
        #post-report-dialog .post-report-select__trigger{min-height:44px;background:var(--card);color:var(--ink);border-color:var(--line);font-size:14px;border-radius:10px}
        #post-report-dialog .post-report-select.is-open{border:1px solid var(--line);border-radius:10px;background:var(--card)}
        #post-report-dialog .post-report-select.is-open .post-report-select__trigger{border:0;border-radius:9px 9px 0 0;min-height:43px;box-shadow:inset 0 -1px 0 var(--line)}
        #post-report-dialog .post-report-select__menu{position:static;z-index:auto;width:100%;padding:4px;border:0;border-radius:0;background:transparent;box-shadow:none;max-height:none;overflow:visible}
        #post-report-dialog .post-report-select__menu[hidden]{display:none!important}
        #post-report-dialog .post-report-select__menu button{display:block;width:100%;min-height:36px;padding:8px 10px;border-radius:6px;font:400 13px/20px var(--font);color:var(--ink);text-align:left}
        #post-report-dialog .post-report-select__menu button:focus-visible{outline:2px solid var(--accent);outline-offset:-2px}
        #post-report-dialog .post-report-select__menu button:hover,#post-report-dialog .post-report-select__menu button[aria-selected=true]{background:var(--chip);color:var(--accent)}
        #post-report-dialog #post-report-details{display:block;width:100%;height:104px;min-height:90px;max-height:180px;padding:12px;border:1px solid var(--line);border-radius:10px;background:var(--card);color:var(--ink);font:400 14px/20px var(--font,inherit);resize:vertical;overflow:auto}
        #post-report-dialog #post-report-details::placeholder{color:var(--muted)}
        #post-report-dialog .r6-report-footer{display:flex;justify-content:flex-end;gap:8px;margin-top:18px}
        #post-report-dialog :is(.r6-report-cancel,.r6-report-submit){display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:10px 14px;border-radius:10px;font-size:14px;font-weight:600;text-decoration:none;text-align:center}
        #post-report-dialog .r6-report-cancel{background:var(--chip);color:var(--ink)}
        #post-report-dialog .r6-report-submit{background:var(--accent,#0b5dd7);color:#fff}
        #post-report-dialog .r6-report-submit:hover{filter:brightness(.94)}
        @media(max-width:480px){#post-report-dialog .r6-report-footer>*{flex:1;min-width:0}#post-report-dialog .r6-report-footer{gap:6px}}

    </style>
    <script>
        (() => {
            const initPostReport = () => {
                const dialog = document.getElementById('post-report-dialog');
                if (!dialog || dialog.dataset.initialized === 'true') return;
                dialog.dataset.initialized = 'true';

                document.addEventListener('click', (event) => {
                    const toggle = event.target.closest('[data-post-actions-toggle]');
                    if (toggle) {
                        event.preventDefault();
                        const root = toggle.closest('[data-post-actions-menu]');
                        const list = root?.querySelector('[data-post-actions-list]');
                        if (!root || !list) return;
                        const opening = list.hidden;
                        document.querySelectorAll('[data-post-actions-list]').forEach((other) => {
                            if (other !== list) {
                                other.hidden = true;
                                other.closest('[data-post-actions-menu]')?.querySelector('[data-post-actions-toggle]')?.setAttribute('aria-expanded', 'false');
                            }
                        });
                        list.hidden = !opening;
                        toggle.setAttribute('aria-expanded', String(opening));
                        return;
                    }

                    const opener = event.target.closest('[data-post-report-open]');
                    if (!opener) {
                        if (!event.target.closest('[data-post-actions-menu]')) {
                            document.querySelectorAll('[data-post-actions-list]').forEach((list) => {
                                list.hidden = true;
                                list.closest('[data-post-actions-menu]')?.querySelector('[data-post-actions-toggle]')?.setAttribute('aria-expanded', 'false');
                            });
                        }
                        return;
                    }
                    const menuRoot = opener.closest('[data-post-actions-menu]');
                    const menuList = menuRoot?.querySelector('[data-post-actions-list]');
                    if (menuList) {
                        menuList.hidden = true;
                        menuRoot.querySelector('[data-post-actions-toggle]')?.setAttribute('aria-expanded', 'false');
                    }
                    event.preventDefault();
                    if (typeof dialog.showModal === 'function') {
                        if (!dialog.open) dialog.showModal();
                    } else {
                        dialog.setAttribute('open', '');
                    }
                });

                dialog.querySelectorAll('[data-post-report-close]').forEach((button) => {
                    button.addEventListener('click', () => {
                        if (typeof dialog.close === 'function') dialog.close();
                        else dialog.removeAttribute('open');
                    });
                });

                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) {
                        if (typeof dialog.close === 'function') dialog.close();
                        else dialog.removeAttribute('open');
                    }
                });

                const select = dialog.querySelector('[data-report-select]');
                if (!select) return;
                const trigger = select.querySelector('[data-report-select-trigger]');
                const menu = select.querySelector('[role="listbox"]');
                const valueInput = dialog.querySelector('#post-report-reason');
                const label = select.querySelector('[data-report-select-label]');
                const error = select.querySelector('[data-report-select-error]');
                if (!trigger || !menu || !valueInput || !label || !error) return;

                const closeMenu = () => {
                    menu.hidden = true;
                    select.classList.remove('is-open');
                    trigger.setAttribute('aria-expanded', 'false');
                };

                trigger.addEventListener('click', () => {
                    const opening = menu.hidden;
                    menu.hidden = !opening;
                    select.classList.toggle('is-open', opening);
                    trigger.setAttribute('aria-expanded', String(opening));
                });

                menu.querySelectorAll('[data-value]').forEach((option) => {
                    option.addEventListener('click', () => {
                        valueInput.value = option.dataset.value;
                        label.textContent = option.textContent.trim();
                        menu.querySelectorAll('[role="option"]').forEach((item) => {
                            item.setAttribute('aria-selected', String(item === option));
                        });
                        error.hidden = true;
                        closeMenu();
                    });
                });

                document.addEventListener('click', (event) => {
                    if (!select.contains(event.target)) closeMenu();
                });

                dialog.querySelector('form')?.addEventListener('submit', (event) => {
                    if (!valueInput.value) {
                        event.preventDefault();
                        error.hidden = false;
                        trigger.focus();
                        menu.hidden = false;
                        select.classList.add('is-open');
                        trigger.setAttribute('aria-expanded', 'true');
                    }
                });

                dialog.addEventListener('close', () => {
                    valueInput.value = '';
                    label.textContent = 'Bir neden seç';
                    error.hidden = true;
                    menu.querySelectorAll('[role="option"]').forEach((item) => item.removeAttribute('aria-selected'));
                    closeMenu();
                });
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initPostReport, { once: true });
            } else {
                initPostReport();
            }
        })();
    </script>
@endsection
