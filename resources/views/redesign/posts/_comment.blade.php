{{-- Yorum (yeni tasarım): avatar, ad, zaman, metin, görseller, tepki, yanıtla, menü; yanıtlar içeride. --}}
@php
    $r6CommentSummary = isset($r6CommentReactions) ? ($r6CommentReactions[$comment->id] ?? []) : (\App\Support\Reactions::forComments([$comment->id])[$comment->id] ?? []);
    $r6CommentMine = isset($r6MyCommentReactions)
        ? ($r6MyCommentReactions[$comment->id] ?? null)
        : (($comment->viewer_reacted ?? false) ? \App\Support\Reactions::display(null) : null);
    $r6CommentTotal = array_sum(array_column($r6CommentSummary, 'count')) ?: (int) ($comment->reactions_count ?? 0);
    $r6CommentTop = $r6CommentMine ?: ($r6CommentSummary[0]['emoji'] ?? '❤️');
    $r6CanEdit = auth()->user()?->is($comment->user) || auth()->user()?->is_admin;
    $r6MenuId = 'r6Yorum'.$comment->id;
@endphp
<article @class(['yorum', 'yanit' => filled($comment->parent_id), 'kart' => $channelCommentCard ?? false]) id="comment-{{ $comment->id }}">
    @if ($comment->user)
        <a href="{{ route('profiles.show', $comment->user) }}" tabindex="-1"><x-redesign.avatar :user="$comment->user" :size="36" /></a>
    @else
        <x-redesign.avatar :size="36" name="OgraFi kullanıcısı" />
    @endif
    <div class="g">
        <b>
            @if (auth()->user()?->is_admin && ($allowModeration ?? true))
                <input class="secim-y" type="checkbox" name="selected_comments[]" value="{{ $comment->id }}" form="{{ $moderationFormId ?? 'comment-moderation-form' }}" aria-label="{{ $comment->user?->displayName() ?? 'Yorum' }} yorumunu seç">
            @endif
            @if ($comment->user)<a href="{{ route('profiles.show', $comment->user) }}">{{ $comment->user->displayName() }}</a>@else OgraFi kullanıcısı @endif
            @if ($comment->user?->hasVerifiedBadge() || $comment->user?->hasVerifiedCompanyBadge())<x-redesign.icon name="badge-check" class="dogru" />@endif
            <span><time datetime="{{ $comment->created_at->toAtomString() }}">{{ $comment->created_at->diffForHumans() }}</time></span>
        </b>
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
        <div class="ye" data-r6-tepki data-r6-benim="{{ $r6CommentMine }}" data-r6-ozet='@json($r6CommentSummary)'>
            @auth
                <form action="{{ route('posts.comments.reactions.like', ['post' => $post, 'comment' => $comment]) }}" method="POST" class="r6-form-ic">
                    @csrf
                    <button type="submit" name="emoji" value="{{ $r6CommentTop }}" @class(['ye-t', 'ye-tepki', 'secili' => $r6CommentMine]) data-emo="{{ $r6CommentTop }}" aria-pressed="{{ $r6CommentMine ? 'true' : 'false' }}" aria-label="Yoruma tepki ver"><i class="emo emo-k">{{ $r6CommentTop }}</i><span class="say">{{ $r6CommentTotal ? \App\Support\CompactNumber::format($r6CommentTotal) : '' }}</span></button>
                    <button type="button" class="ye-t ekle" aria-label="Başka bir tepki seç" aria-haspopup="dialog"><x-redesign.icon name="plus" /></button>
                </form>
            @else
                <a class="ye-t ye-tepki" href="{{ route('login') }}" aria-label="Tepki vermek için giriş yap"><i class="emo emo-k">{{ $r6CommentTop }}</i><span class="say">{{ $r6CommentTotal ? \App\Support\CompactNumber::format($r6CommentTotal) : '' }}</span></a>
            @endauth
            @if (blank($comment->parent_id) && ($r6YorumIzni ?? true))
                <a class="ye-t" href="{{ route('posts.show', ['post' => $post, 'reply_to' => $comment->id]) }}#comment-body"><x-redesign.icon name="reply" />Yanıtla</a>
            @endif
            @if (($comment->replies_count ?? 0) > 0)
                <span>{{ $comment->replies_count }} yanıt</span>
            @endif
            <span class="acilir sag-ac" style="margin-left:auto">
                <button type="button" class="ye-t" data-r6-ac="{{ $r6MenuId }}" aria-expanded="false" aria-haspopup="menu" aria-label="Yorum menüsü"><x-redesign.icon name="ellipsis" /></button>
                <span class="menu-k" id="{{ $r6MenuId }}" role="menu" hidden>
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
            <div class="yanitlar">
                @foreach ($comment->replies as $reply)
                    @include('posts._comment', ['comment' => $reply, 'post' => $post, 'channelCommentCard' => false, 'showPostLink' => false])
                @endforeach
            </div>
        @endif
    </div>
</article>
