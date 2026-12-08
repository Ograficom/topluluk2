<article class="card post" @if ($homeSkeleton ?? false) data-home-skeleton @endif>
    <section class="card-body">
        <header class="post__header">
            <div class="user-box">
                @php
    $coauthorList = $post->advertisement_id ? collect() : $post->coauthors;
    if (auth()->check() && $coauthorList->isNotEmpty()) {
        $coauthorList = $coauthorList->reject(fn ($coauthor) => \App\Services\PostCollaboration::blocked(auth()->user(), $coauthor));
    }
@endphp
                @if ($coauthorList->isNotEmpty())
                    <span class="post-coauthor-avatar-stack" style="display:inline-flex;align-items:center;flex:none;isolation:isolate;vertical-align:middle">
                @endif
                @if ($post->user)
                    <a href="{{ route('profiles.show', $post->user) }}" class="avatar">
                        <img src="{{ $post->user->avatarUrl() }}" alt="" width="40" height="40" loading="lazy">
                    </a>
                @else
                    <span class="avatar">
                        <img src="{{ asset('assets/img/noavatar.png') }}" alt="" width="40" height="40">
                    </span>
                @endif
                @if ($coauthorList->isNotEmpty())
                    @include('posts._coauthors', ['post' => $post, 'coauthorList' => $coauthorList, 'avatarsOnly' => true])
                    </span>
                @endif
                <div class="user-box-content">
                    <a href="{{ $post->user ? route('profiles.show', $post->user) : route('posts.index') }}" class="name">
                        <span class="name-text">{{ $post->user?->displayName() ?? 'OgraFi yazarı' }}</span>
                        @if ($post->user?->hasVerifiedCompanyBadge())
                            <x-company-verified-badge size="14" />
                        @endif
                        @if ($post->user?->hasVerifiedBadge())
                            <span class="verify" role="img" aria-label="Doğrulanmış hesap">
                                <x-repost-icon name="verify" size="14" />
                            </span>
                        @endif
                    </a>

                    @include('posts._coauthors', ['post' => $post, 'coauthorList' => $coauthorList])
                    <div class="meta">
                        @if ($post->channel)
                            <a href="{{ route('channels.show', $post->channel) }}">{{ $post->channel->name }}</a>
                        @endif
                        <span class="post-publication-meta">
                            <time datetime="{{ $post->published_at?->toAtomString() }}">
                                {{ $post->published_at?->diffForHumans() ?? $post->created_at->diffForHumans() }}
                            </time>
                            @include('posts._edit-history', ['post' => $post])
                        </span>
                    </div>
                </div>
            </div>
        </header>

        <div class="post__short">
            <h2 class="post__short-title h3">
                <a href="{{ route('posts.show', $post) }}" class="color-title">
                    <span class="post__short-title-text">{!! \App\Support\SpamWordMask::render($post->title) !!}</span>
                </a>
            </h2>

            @if (filled($post->excerpt))
                <div class="text-clamp-3 color-text">{!! \App\Support\SpamWordMask::render($post->excerpt) !!}</div>
            @endif

            @if ($post->tagRecords->isNotEmpty())
                <div class="post__tags">
                    @foreach ($post->tagRecords as $tag)
                        <a href="{{ route('tags.show', ['tag' => $tag->slug]) }}">{{ $tag->name }}</a>
                    @endforeach
                </div>
            @elseif ($post->tags)
                <div class="post__tags">
                    @foreach ($post->tags as $tag)
                        <a href="{{ route('tags.show', ['tag' => \Illuminate\Support\Str::slug($tag)]) }}">{{ $tag }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    @if ($post->quoted_post_id)
        <section class="card-body post-quote-section">
            @include('posts._quoted-post', ['source' => $post->visibleQuotedPost()])
        </section>
    @endif

    @if ($post->coverImageUrl() || count($post->galleryImageUrls()) > 0 || filled($post->video_url) || filled($post->video_path))
        <section class="card-body post__short-media">
            @include('posts._media', ['post' => $post])
        </section>
    @endif

    <footer class="post__footer card-body">
        <div class="post__footer-stats small color-gray">
            <span>{{ number_format($post->likes_count ?? 0) }} beğeni</span>
            <span>{{ number_format($post->views ?? 0) }} görüntülenme</span>
        </div>
        @if ($post->user?->publicUsername())
            <a class="small color-gray" href="{{ route('profiles.show', $post->user) }}">{{ '@'.$post->user->publicUsername() }}</a>
        @endif
    </footer>

    @include('posts._interactions', ['post' => $post, 'interactionContainerClass' => 'card-body'])

    @if ($post->relationLoaded('comments') && $post->comments->isNotEmpty())
        @php($latestComment = $post->comments->first())
        <div class="user-box user-box-md post__bestcomm card-body">
            <div class="avatar online">
                <img src="{{ $latestComment->user?->avatarUrl() ?? asset('assets/img/noavatar.png') }}" alt="Comment author" width="40" height="40" loading="lazy">
            </div>
            <div class="post__bestcomm-text text-clamp-1 color-text">{!! \App\Support\SpamWordMask::render(trim(strip_tags($latestComment->body)), 'comment') !!}</div>
        </div>
    @endif
</article>
