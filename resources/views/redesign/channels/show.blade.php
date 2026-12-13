@extends('layouts.app')

@section('r6', '1')

@section('title', $channel->meta_title ?: $channel->name.' Forumu ve Güncel Konular')
@section('description', \Illuminate\Support\Str::limit(trim(strip_tags($channel->meta_description ?: $channel->description ?: $channel->name.' kanalındaki güncel forum yazılarını, soruları ve topluluk yorumlarını keşfedin.')), 160, ''))
@section('canonical', $channel->canonical_url ?: route('channels.show', $channel))
@section('robots', ($channel->robots_index ?? true) ? 'index,follow' : 'noindex,follow')
@if (filled($channel->meta_keywords))
    @section('seo_keywords', $channel->meta_keywords)
@endif
@section('og_type', 'website')
@if (filled($channel->og_image))
    @section('seo_image', filter_var($channel->og_image, FILTER_VALIDATE_URL) ? $channel->og_image : \Illuminate\Support\Facades\Storage::disk('public')->url($channel->og_image))
@elseif ($channel->image_path)
    @section('seo_image', \Illuminate\Support\Facades\Storage::disk('public')->url($channel->image_path))
@endif

@push('head')
    <script type="application/ld+json">
        {!! json_encode([
            '@@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $channel->name.' Forumu',
            'description' => \Illuminate\Support\Str::limit(trim(strip_tags($channel->meta_description ?: $channel->description ?: $channel->name.' forumundaki güncel konular ve topluluk paylaşımları.')), 300, ''),
            'url' => route('channels.show', $channel),
            'isPartOf' => ['@type' => 'WebSite', 'name' => 'OgraFi', 'url' => url('/')],
            'breadcrumb' => [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Ana Sayfa', 'item' => route('posts.index')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Forum Kanalları', 'item' => route('channels.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $channel->name, 'item' => route('channels.show', $channel)],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush

@section('content')
    @php
        \App\Support\ViewerState::prime($posts->pluck('id'));
        $r6Tab = request('tab') === 'comments' ? 'yorumlar' : 'yazilar';
        $r6Authors = $posts->getCollection()->pluck('user')->filter()->unique('id')->take(5);
        $r6Sorts = ['date' => 'Tarih', 'updated' => 'Son güncelleme', 'popular' => 'Popülerlik', 'views' => 'Görüntülenme', 'comments' => 'Yorumlar'];
        $r6Sort = $r6Sorts[request('sort', 'date')] ?? 'Tarih';
        $r6AllComments = $comments->getCollection()->flatMap(fn ($c) => collect([$c])->merge($c->replies));
        $r6CommentReactions = \App\Support\Reactions::forComments($r6AllComments->pluck('id'));
        $r6MyCommentReactions = auth()->check()
            ? \App\Models\CommentReaction::query()->whereIn('comment_id', $r6AllComments->pluck('id'))->where('user_id', auth()->id())->get()
                ->mapWithKeys(fn ($r) => [$r->comment_id => \App\Support\Reactions::display($r->emoji)])->all()
            : [];
    @endphp
    <section class="kart profil kanal-k">
        <div class="kapak" @if ($channel->cover_path) style="position:relative;overflow:hidden" @endif>@if ($channel->cover_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($channel->cover_path) }}" alt="" style="display:block;width:100%;height:100%;object-fit:cover;object-position:center">@endif</div>
        <div class="ust3">
            <x-redesign.channel-icon :channel="$channel" class="buyuk" />
            <div class="dug">
                @auth
                    <form action="{{ route('channels.subscribe', $channel) }}" method="POST" data-r6-gecis data-r6-alan="subscribed" data-r6-durum="{{ $isSubscribed ? '1' : '0' }}" data-r6-acik="Abonesin" data-r6-kapali="Abone ol">
                        @csrf
                        <button type="submit" @class(['mavi', 'abone', 'oldu' => $isSubscribed]) aria-pressed="{{ $isSubscribed ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><x-redesign.icon name="check" class="acik-i" /><span class="yazi-t">{{ $isSubscribed ? 'Abonesin' : 'Abone ol' }}</span></button>
                    </form>
                    @if (auth()->user()->is_admin)
                        <span class="acilir sag-ac">
                            <button class="yuv" type="button" data-r6-ac="r6KanalMenu" aria-expanded="false" aria-haspopup="menu" aria-label="Kanal yönetimi"><x-redesign.icon name="ellipsis" /></button>
                            <span class="menu-k" id="r6KanalMenu" role="menu" hidden>
                                <a href="{{ route('channels.edit', $channel) }}"><x-redesign.icon name="pencil" />Kanalı düzenle</a>
                                <a href="{{ route('channels.create') }}"><x-redesign.icon name="folder-plus" />Kanal oluştur</a>
                            </span>
                        </span>
                    @endif
                @else
                    <a class="mavi abone" href="{{ route('login') }}"><x-redesign.icon name="plus" />Abone ol</a>
                @endauth
            </div>
            <h1>{{ $channel->name }}</h1>
            @if (filled($channel->description))<p class="bio">{{ $channel->description }}</p>@endif
            <div class="sayi">
                <span><b>{{ number_format($channel->subscribers_count ?? $subscribers->count(), 0, ',', '.') }}</b> abone</span>
                <span><b>{{ number_format($posts->total(), 0, ',', '.') }}</b> yazı</span>
                <span><b>{{ number_format($channelCommentsCount, 0, ',', '.') }}</b> yorum</span>
            </div>
            @php
                $r6Konular = \App\Support\TopicLinks::channelTopics($channel);
            @endphp
            @if ($r6Konular->isNotEmpty())
                <nav class="r6-konu-serit kanalda" aria-label="{{ $channel->name }} alt konuları">
                    <span class="r6-konu-baslik">Konular</span>
                    @foreach ($r6Konular as $r6Konu)
                        <a href="{{ $r6Konu['url'] }}">{{ $r6Konu['name'] }}</a>
                    @endforeach
                </nav>
            @endif
            @if ($r6Authors->isNotEmpty())
                <div class="pop-yaz">Popüler yazarlar:<span class="yigin">@foreach ($r6Authors as $author)<a href="{{ route('profiles.show', $author) }}" title="{{ $author->displayName() }}"><x-redesign.avatar :user="$author" :size="28" /></a>@endforeach</span></div>
            @endif
        </div>
    </section>

    <section class="kart psekme-k">
        <div class="psekme" role="tablist">
            <a href="{{ request()->fullUrlWithQuery(['tab' => null]) }}" role="tab" data-r6-sekme="yazilar" @class(['aktif' => $r6Tab === 'yazilar']) aria-selected="{{ $r6Tab === 'yazilar' ? 'true' : 'false' }}">Yazılar</a>
            <a href="{{ request()->fullUrlWithQuery(['tab' => 'comments']) }}" role="tab" data-r6-sekme="yorumlar" @class(['aktif' => $r6Tab === 'yorumlar']) aria-selected="{{ $r6Tab === 'yorumlar' ? 'true' : 'false' }}">Yorumlar</a>
        </div>
        <span class="acilir sag-ac" style="margin-left:auto">
            <button type="button" class="sirala-s" data-r6-ac="r6KanalSira" aria-expanded="false" aria-haspopup="menu">{{ $r6Sort }}<x-redesign.icon name="chevron-down" /></button>
            <span class="menu-k" id="r6KanalSira" role="menu" hidden style="top:36px">
                @foreach ($r6Sorts as $sortKey => $label)
                    <a href="{{ request()->fullUrlWithQuery(['sort' => $sortKey, 'page' => 1]) }}" @class(['secili-m' => request('sort', 'date') === $sortKey])>{{ $label }}</a>
                @endforeach
            </span>
        </span>
    </section>

    <div data-r6-panel="yazilar" role="tabpanel" id="channel-panel-posts" @if ($r6Tab !== 'yazilar') hidden @endif>
        @forelse ($posts as $post)
            @include('posts._card', ['post' => $post])
        @if ((($posts instanceof \Illuminate\Pagination\AbstractPaginator ? ($posts->firstItem() ?? 1) - 1 : 0) + $loop->iteration) % 4 === 0)
            @include('partials.shop-featured-feed')
        @endif
        @empty
            @include('r6.bos', ['gorsel' => 'assets/redesign/channel-empty.webp', 'baslik' => 'Bu kanalda henüz yazı yok', 'aciklama' => 'İlk yazılar yayınlandığında burada görünecek.'])
        @endforelse
        @include('layouts._pagination', ['paginator' => $posts])
    </div>

    <div data-r6-panel="yorumlar" role="tabpanel" id="channel-panel-comments" @if ($r6Tab !== 'yorumlar') hidden @endif>
        @if ($comments->isNotEmpty())
            <section class="kart yorumlar comments-tree-list">
                @foreach ($comments as $comment)
                    @include('posts._comment', ['comment' => $comment, 'post' => $comment->post, 'allowModeration' => false, 'showPostLink' => true])
                @endforeach
            </section>
        @else
            @include('r6.bos', ['ikon' => 'messages-square', 'baslik' => 'Henüz yorum yok', 'aciklama' => 'Bu kanaldaki yazılara yapılan yorumlar burada görünecek.'])
        @endif
        @include('layouts._pagination', ['paginator' => $comments])
    </div>
@endsection

