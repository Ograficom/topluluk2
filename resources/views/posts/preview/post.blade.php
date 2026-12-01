@php
    $viewerReaction = $post->relationLoaded('reactions') ? $post->reactions->first()?->type : null;
    $bookmarked = $post->getAttribute('is_bookmarked') ?? auth()->user()->bookmarks()->whereKey($post->id)->exists();
    $pictures = collect(array_merge([$post->coverImageUrl()], $post->galleryImageUrls()))->filter()->unique()->values();
    $latestComment = $post->relationLoaded('comments') ? $post->comments->where('is_spam', false)->first() : null;
@endphp
<article class="box post feed__item l-island-round preview-card" data-post-id="{{ $post->id }}">
    <div class="post-inner">
        <header class="author content-header">
            @if($post->user)
                <a class="preview-avatar-wrap" href="{{ route('profiles.show',$post->user) }}">
                    <img class="avatar" src="{{ $post->user->avatarUrl() }}" alt="" loading="lazy">
                    @if($post->channel?->image_path)
                        <img class="preview-channel-avatar" src="{{ asset('storage/'.$post->channel->image_path) }}" alt="">
                    @endif
                </a>
            @else
                <img class="avatar" src="{{ asset('assets/img/noavatar.png') }}" alt="">
            @endif
            <div class="author-info">
                <strong>
                    @if($post->user)
                        <a href="{{ route('profiles.show',$post->user) }}">{{ $post->user->displayName() }}</a>
                        @if($post->user->hasVerifiedBadge() || $post->user->hasVerifiedCompanyBadge())
                            <svg class="preview-verified" width="15" height="15" viewBox="0 0 24 24" aria-label="Doğrulanmış hesap"><circle cx="12" cy="12" r="10" fill="currentColor"/><path d="m7 12 3 3 7-7" fill="none" stroke="white" stroke-width="2" stroke-linecap="round"/></svg>
                        @endif
                    @else Ografi yazarı @endif
                </strong>
                <div class="muted author-meta">
                    @if($post->channel)<a href="{{ route('channels.show',$post->channel) }}">{{ $post->channel->name }}</a><span>·</span>@endif
                    <time datetime="{{ $post->published_at?->toAtomString() }}">{{ $post->published_at?->diffForHumans() }}</time>
                </div>
            </div>
            @if($post->user && $post->user->id !== auth()->id())
                <a class="preview-profile-link" href="{{ route('profiles.show',$post->user) }}">Profil</a>
            @endif
            <details class="post-more">
                <summary aria-label="Gönderi seçenekleri">···</summary>
                <div class="more-menu">
                    <a href="{{ route('posts.show',$post) }}">Gönderiyi aç</a>
                    <button type="button" data-copy-url="{{ route('posts.show',$post) }}">Bağlantıyı kopyala</button>
                    @if($post->user_id === auth()->id())<a href="{{ route('posts.edit',$post) }}">Düzenle</a>@endif
                </div>
            </details>
        </header>
        <div class="preview-card-copy">
            <h2><a href="{{ route('posts.show',$post) }}">{{ $post->title }}</a></h2>
            @if(filled($post->excerpt))<p class="excerpt">{{ $post->excerpt }}</p>@endif
        </div>
        @if($pictures->isNotEmpty())
            <div class="preview-media {{ $pictures->count()>1 ? 'preview-media-grid' : '' }}">
                @foreach($pictures->take(4) as $picture)
                    <a href="{{ route('posts.show',$post) }}" class="preview-media-tile">
                        <img src="{{ $picture }}" alt="" loading="lazy" decoding="async">
                        @if($loop->iteration===4 && $pictures->count()>4)<span class="preview-media-more">+{{ $pictures->count()-4 }}</span>@endif
                    </a>
                @endforeach
            </div>
        @endif
        @if($post->tagRecords->isNotEmpty())
            <div class="tags">@foreach($post->tagRecords->take(4) as $tag)<a class="tag" href="{{ route('tags.show',['tag'=>$tag->slug]) }}">#{{ $tag->name }}</a>@endforeach</div>
        @endif
        @include('posts.preview.post-footer')
        @if($latestComment)
            <a class="preview-comment-snippet" href="{{ route('posts.show',$post) }}#comments">
                <img src="{{ $latestComment->user?->avatarUrl() ?? asset('assets/img/noavatar.png') }}" alt="" loading="lazy">
                <div><strong>{{ $latestComment->user?->displayName() ?? 'Ografi üyesi' }}</strong><p>{{ \Illuminate\Support\Str::limit(trim(strip_tags($latestComment->body)),120) }}</p></div>
            </a>
        @endif
    </div>
</article>
