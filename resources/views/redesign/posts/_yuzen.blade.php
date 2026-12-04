{{-- Yazı sayfasında yüzen hap (dtf.ru'daki gibi): yazı okunurken ekranın altında durur. Kalp tepkilerin toplamını gösterir,
     basınca ❤️ verir (yeniden basınca geri alır); yorum sayısı yorumlara götürür; paylaş yukarı açılır: bağlantıyı kopyala,
     Telegram'da paylaş, favorilere ekle, yorumla yeniden paylaş. Yazının alt satırı (.alt) görününce gizlenir (redesign.js). --}}
@php
    $r6FloatTotal = collect(\App\Support\ViewerState::reactions((int) $post->id))->sum('count');
    // ❤️'in tepki kataloğundaki anahtarı (r:<id>); katalog yoksa emojinin kendisi
    $r6FloatLike = \App\Support\CustomReactions::tokenFor((string) config('redesign.reactions.like_default', '❤️'));
    $r6FloatComments = (int) ($post->comments_count ?? 0);
    $r6FloatUrl = route('posts.show', $post);
    $r6FloatMenuId = 'r6YuzenPaylas'.$post->id;
    $r6FloatBookmarked = $post->getAttribute('is_bookmarked');
    if ($r6FloatBookmarked === null) {
        $r6FloatBookmarked = in_array((int) $post->id, \App\Support\ViewerState::bookmarkIds(), true);
    }
@endphp
<div class="yuzen" data-r6-yuzen>
    <div class="yz-hap">
        @auth
            <button type="button" class="yz-b" data-r6-yuzen-kalp="{{ $r6FloatLike }}" aria-pressed="false" aria-label="Kalp bırak, {{ $r6FloatTotal }} tepki"><i><x-redesign.icon name="heart" /></i>{{ $r6FloatTotal ? \App\Support\CompactNumber::format($r6FloatTotal) : '' }}</button>
        @else
            <a class="yz-b" href="{{ route('login') }}" aria-label="{{ $r6FloatTotal }} tepki, tepki vermek için giriş yap"><i><x-redesign.icon name="heart" /></i>{{ $r6FloatTotal ? \App\Support\CompactNumber::format($r6FloatTotal) : '' }}</a>
        @endauth
        <a class="yz-b" href="{{ $r6FloatUrl }}#comments" aria-label="Yorumlar, {{ $r6FloatComments }}"><i><x-redesign.icon name="message-circle" /></i>{{ $r6FloatComments ? \App\Support\CompactNumber::format($r6FloatComments) : '' }}</a>
        <span class="acilir yz-paylas">
            <button type="button" class="yz-b" data-r6-ac="{{ $r6FloatMenuId }}" aria-expanded="false" aria-haspopup="menu" aria-controls="{{ $r6FloatMenuId }}" aria-label="Paylaş"><i><x-redesign.icon name="forward" /></i></button>
            <span class="menu-k" id="{{ $r6FloatMenuId }}" role="menu" hidden>
                <button type="button" data-r6-kopyala="{{ $r6FloatUrl }}"><x-redesign.icon name="link" /><span>Bağlantıyı kopyala</span></button>
                <a href="https://t.me/share/url?url={{ urlencode($r6FloatUrl) }}&amp;text={{ urlencode($post->title) }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="send" />Telegram'da paylaş</a>
                @auth
                    <button type="button" data-r6-yuzen-kaydet aria-pressed="{{ $r6FloatBookmarked ? 'true' : 'false' }}"><x-redesign.icon name="bookmark" @class(['kayitli' => $r6FloatBookmarked]) /><span class="yazi-t">{{ $r6FloatBookmarked ? 'Favorilerden çıkar' : 'Favorilere ekle' }}</span></button>
                    @unless ($post->advertisement_id)
                        <a href="{{ route('posts.reposts.create', $post) }}" data-post-composer-trigger><x-redesign.icon name="message-square-quote" />Yorumla yeniden paylaş</a>
                    @endunless
                @else
                    <a href="{{ route('login') }}"><x-redesign.icon name="bookmark" />Favorilere eklemek için giriş yap</a>
                    @unless ($post->advertisement_id)
                        <a href="{{ route('login') }}"><x-redesign.icon name="message-square-quote" />Yeniden paylaşmak için giriş yap</a>
                    @endunless
                @endauth
            </span>
        </span>
    </div>
</div>
