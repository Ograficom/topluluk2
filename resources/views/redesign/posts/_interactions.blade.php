{{-- Yazının alt satırı: yorumlar, kaydet, paylaş; sağda görüntülenme. Kartta ve yazı sayfasında. Paylaş, dtf.ru'daki gibi
     altına açılan tek kutu: bağlantıyı kopyala, Telegram'da paylaş, yorumla yeniden paylaş ve repost (sayısı da orada). --}}
@php
    $r6Bookmarked = $post->getAttribute('is_bookmarked');
    if ($r6Bookmarked === null) {
        $r6Bookmarked = in_array((int) $post->id, \App\Support\ViewerState::bookmarkIds(), true);
    }
    $r6BookmarkCount = \App\Support\ViewerState::bookmarkCount((int) $post->id);
    $r6RepostCount = \App\Support\ViewerState::repostCount((int) $post->id);
    $r6ShareId = 'r6Paylas'.$post->id.($r6ShareSuffix ?? '');
    $r6StatisticsId = 'r6Stats-'.\Illuminate\Support\Str::uuid();
    $r6PostUrl = route('posts.show', $post);
    $r6TestViews = \App\Support\ViewerState::testViewCount($post);
    $r6DisplayViews = (int) $post->views + $r6TestViews;
@endphp
<div class="alt">
    <a class="adug" href="{{ $r6PostUrl }}#comments" aria-label="Yorumlar, {{ $post->comments_count ?? 0 }}"><i><x-redesign.icon name="message-circle" /></i>{{ ($post->comments_count ?? 0) ? \App\Support\CompactNumber::format($post->comments_count) : '' }}</a>
    @auth
        <form action="{{ route('posts.bookmarks.toggle', $post) }}" method="POST" data-r6-gecis data-r6-alan="bookmarked" data-r6-durum="{{ $r6Bookmarked ? '1' : '0' }}" data-r6-acik="Favorilerden çıkar" data-r6-kapali="Favorilere ekle" data-r6-dolu>
            @csrf
            <button type="submit" class="adug" aria-pressed="{{ $r6Bookmarked ? 'true' : 'false' }}" aria-label="{{ $r6Bookmarked ? 'Favorilerden çıkar' : 'Favorilere ekle' }}"><i><x-redesign.icon name="bookmark" @class(['kayitli' => $r6Bookmarked]) /></i>{{ $r6BookmarkCount ?: '' }}</button>
        </form>
    @else
        <a class="adug" href="{{ route('login') }}" aria-label="Favorilere eklemek için giriş yap"><i><x-redesign.icon name="bookmark" /></i>{{ $r6BookmarkCount ?: '' }}</a>
    @endauth
    <span class="acilir paylas-k">
        <button type="button" class="adug" data-r6-ac="{{ $r6ShareId }}" aria-expanded="false" aria-haspopup="menu" aria-controls="{{ $r6ShareId }}" aria-label="Paylaş"><i><x-redesign.icon name="forward" /></i></button>
        <span class="menu-k" id="{{ $r6ShareId }}" role="menu" hidden>
            <button type="button" data-r6-kopyala="{{ $r6PostUrl }}"><x-redesign.icon name="link" /><span>Bağlantıyı kopyala</span></button>
            <a href="https://t.me/share/url?url={{ urlencode($r6PostUrl) }}&amp;text={{ urlencode($post->title) }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="send" />Telegram'da paylaş</a>
            @auth
                @unless ($post->advertisement_id)
                    <a href="{{ route('posts.reposts.create', $post) }}" data-post-composer-trigger><x-redesign.icon name="message-square-quote" />Yorumla yeniden paylaş</a>
                    <form action="{{ route('posts.reposts.toggle', $post) }}" method="POST">
                        @csrf
                        <button type="submit"><x-redesign.icon name="repeat-2" /><span>{{ in_array((int) $post->id, \App\Support\ViewerState::repostIds(), true) ? 'Repostu geri al' : 'Repost' }}</span>@if ($r6RepostCount)<span class="say-m">{{ \App\Support\CompactNumber::format($r6RepostCount) }}</span>@endif</button>
                    </form>
                @endunless
            @else
                <a href="{{ route('login') }}"><x-redesign.icon name="repeat-2" /><span>Repost için giriş yap</span>@if ($r6RepostCount)<span class="say-m">{{ \App\Support\CompactNumber::format($r6RepostCount) }}</span>@endif</a>
            @endauth
        </span>
    </span>
    <span class="sag-g">
        <button class="adug post-statistics-trigger" type="button" data-post-statistics-open aria-haspopup="dialog" aria-expanded="false" aria-controls="{{ $r6StatisticsId }}" @if($r6TestViews) title="Test görüntülenmeleri dahil" @endif aria-label="{{ number_format($r6DisplayViews, 0, ',', '.') }} görüntülenme{{ $r6TestViews ? ', test görüntülenmeleri dahil' : '' }}, gönderi istatistiklerini göster"><i><x-redesign.icon name="eye" /></i><span>{{ \App\Support\CompactNumber::format($r6DisplayViews) }}@if($r6TestViews)<small style="font-size:10px;color:var(--muted);margin-left:3px">Test dahil</small>@endif</span></button>
    </span>
</div>

@include('posts._statistics', ['post' => $post, 'r6StatisticsId' => $r6StatisticsId, 'r6TestViews' => $r6TestViews])
