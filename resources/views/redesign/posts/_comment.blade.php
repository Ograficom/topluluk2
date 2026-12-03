{{-- Yorum (yeni tasarım, dtf gibi): avatarın yanında ad ve altında zaman; metin, görseller; tepkiler hap hap (sayılarıyla) ve
     "+" seçici; altında "N yanıt" (yanıtları açar / kapar), "Yanıtla" ve "⋯" menüsü; yanıtlar içeride. Yöneticinin seçim kutusu
     üzerine gelince görünür, seçili yorum olunca altta "Seçili yorumlar" çubuğu çıkar. --}}
@php
    $r6CommentSummary = isset($r6CommentReactions) ? ($r6CommentReactions[$comment->id] ?? []) : (\App\Support\Reactions::forComments([$comment->id])[$comment->id] ?? []);
    $r6CommentMine = isset($r6MyCommentReactions)
        ? ($r6MyCommentReactions[$comment->id] ?? null)
        : (($comment->viewer_reacted ?? false) ? \App\Support\Reactions::display(null) : null);
    if (! $r6CommentSummary && (int) ($comment->reactions_count ?? 0) > 0) {
        // emoji sütunundan önceki beğeniler: tek bir ❤️ hapı
        $r6CommentSummary = [['emoji' => \App\Support\Reactions::display(null), 'count' => (int) $comment->reactions_count]];
    }
    $r6CanEdit = auth()->user()?->is($comment->user) || auth()->user()?->is_admin;
    $r6MenuId = 'r6Yorum'.$comment->id;
    $r6ReplyCount = (int) ($comment->replies_count ?? $comment->replies->count());
@endphp
<article @class(['yorum', 'yanit' => filled($comment->parent_id), 'kart' => $channelCommentCard ?? false]) id="comment-{{ $comment->id }}">
    @if ($comment->user)
        <a class="yorum-av" href="{{ route('profiles.show', $comment->user) }}" tabindex="-1"><x-redesign.avatar :user="$comment->user" :size="36" /></a>
    @else
        <span class="yorum-av"><x-redesign.avatar :size="36" name="OgraFi kullanıcısı" /></span>
    @endif
    <div class="g">
        <div class="yorum-bas">
            <b>
                @if (auth()->user()?->is_admin && ($allowModeration ?? true))
                    <input class="secim-y" type="checkbox" name="selected_comments[]" value="{{ $comment->id }}" form="{{ $moderationFormId ?? 'comment-moderation-form' }}" aria-label="{{ $comment->user?->displayName() ?? 'Yorum' }} yorumunu seç">
                @endif
                @if ($comment->user)<a href="{{ route('profiles.show', $comment->user) }}">{{ $comment->user->displayName() }}</a>@else OgraFi kullanıcısı @endif
                <x-redesign.dogrulama :user="$comment->user" />
            </b>
            <a class="zaman" href="#comment-{{ $comment->id }}"><time datetime="{{ $comment->created_at->toAtomString() }}" title="{{ $comment->created_at->format('d.m.Y H:i') }}">{{ $comment->created_at->diffForHumans() }}</time></a>
        </div>
        @if (filled($comment->body))
            <p>{!! nl2br(e($comment->body)) !!}</p>
        @endif
        @if ($imageUrls = $comment->imageUrls())
            <div class="yorum-gorsel comments-image-gallery">
                @foreach ($imageUrls as $imageUrl)
                    <a href="{{ $imageUrl }}" data-fancybox="post-comment-{{ $comment->id }}"><img src="{{ $imageUrl }}" alt="Yorum eki" loading="lazy"></a>
                @endforeach
            </div>
        @endif
        @if (($showPostLink ?? false) && $comment->post)
            <a class="yorum-yazi" href="{{ route('posts.show', $comment->post) }}"><x-redesign.icon name="file-text" /><span>{{ $comment->post->title }}</span></a>
        @endif
        <div class="tepkiler yorum-tepki" data-r6-tepki data-r6-benim="{{ $r6CommentMine }}" data-r6-ozet='@json($r6CommentSummary)'>
            @auth
                <form class="tepki" action="{{ route('posts.comments.reactions.like', ['post' => $post, 'comment' => $comment]) }}" method="POST">
                    @csrf
                    @foreach ($r6CommentSummary as $item)
                        <button type="submit" name="emoji" value="{{ $item['emoji'] }}" data-emo="{{ $item['emoji'] }}" @class(['secili' => $item['emoji'] === $r6CommentMine]) aria-pressed="{{ $item['emoji'] === $r6CommentMine ? 'true' : 'false' }}" aria-label="{{ $item['emoji'] }} {{ $item['count'] }}"><i class="emo">{{ $item['emoji'] }}</i>{{ \App\Support\CompactNumber::format($item['count']) }}</button>
                    @endforeach
                    <button type="button" class="tepki-ekle" aria-label="Yoruma tepki ver" aria-haspopup="dialog"><x-redesign.icon name="plus" /></button>
                </form>
            @else
                <span class="tepki">
                    @foreach ($r6CommentSummary as $item)
                        <a href="{{ route('login') }}" data-emo="{{ $item['emoji'] }}" aria-label="{{ $item['emoji'] }} {{ $item['count'] }}, tepki vermek için giriş yap"><i class="emo">{{ $item['emoji'] }}</i>{{ \App\Support\CompactNumber::format($item['count']) }}</a>
                    @endforeach
                    <a class="tepki-ekle" href="{{ route('login') }}" aria-label="Tepki vermek için giriş yap"><x-redesign.icon name="plus" /></a>
                </span>
            @endauth
        </div>
        <div class="ye">
            @if ($r6ReplyCount > 0 && $comment->replies->isNotEmpty())
                <button type="button" class="ye-yanit" data-r6-yanitlar="yanitlar-{{ $comment->id }}" aria-expanded="true" aria-controls="yanitlar-{{ $comment->id }}">{{ $r6ReplyCount }} yanıt</button>
            @endif
            @guest
                @if (blank($comment->parent_id))
                    <a class="ye-t" href="{{ route('login') }}">Yanıtla</a>
                @endif
            @else
                @if (blank($comment->parent_id) && ($r6YorumIzni ?? true))
                    <a class="ye-t" href="{{ route('posts.show', ['post' => $post, 'reply_to' => $comment->id]) }}#comment-body">Yanıtla</a>
                @endif
            @endguest
            <span class="acilir">
                <button type="button" class="ye-t ye-menu" data-r6-ac="{{ $r6MenuId }}" aria-expanded="false" aria-haspopup="menu" aria-label="Yorum menüsü"><x-redesign.icon name="ellipsis" /></button>
                <span class="menu-k" id="{{ $r6MenuId }}" role="menu" hidden>
                    <a href="#comment-{{ $comment->id }}" data-r6-kopyala="{{ route('posts.show', $post) }}#comment-{{ $comment->id }}"><x-redesign.icon name="link" /><span>Bağlantıyı kopyala</span></a>
                    <a href="mailto:{{ config('mail.from.address') }}?subject={{ rawurlencode('Yorum bildirimi') }}&amp;body={{ rawurlencode(route('posts.show', $post).'#comment-'.$comment->id) }}"><x-redesign.icon name="flag" />Bildir</a>
                    @if ($r6CanEdit)
                        <a href="#comment-edit-{{ $comment->id }}" data-comment-edit-toggle="{{ $comment->id }}"><x-redesign.icon name="pencil" />Düzenle</a>
                    @endif
                </span>
            </span>
        </div>

        @if ($r6CanEdit)
            <form id="comment-edit-{{ $comment->id }}" class="yorum-duzenle" action="{{ route('posts.comments.update', ['post' => $post, 'comment' => $comment]) }}" method="POST" hidden data-comment-edit-form>
                @csrf
                @method('PATCH')
                <label class="sr" for="comment-edit-body-{{ $comment->id }}">Yorumu düzenle</label>
                <textarea class="girdi" id="comment-edit-body-{{ $comment->id }}" name="body" rows="4" maxlength="5000" required>{{ $comment->body }}</textarea>
                @error('body')<p class="hata-m">{{ $message }}</p>@enderror
                <div class="dug-sira" style="margin-top:10px">
                    <button class="gri" type="button" data-comment-edit-cancel="{{ $comment->id }}">Vazgeç</button>
                    <button class="mavi" type="submit">Kaydet</button>
                </div>
            </form>
        @endif

        @if ($comment->replies->isNotEmpty())
            <div class="yanitlar" id="yanitlar-{{ $comment->id }}">
                @foreach ($comment->replies as $reply)
                    @include('posts._comment', ['comment' => $reply, 'post' => $post, 'channelCommentCard' => false, 'showPostLink' => false])
                @endforeach
            </div>
        @endif
    </div>
</article>
