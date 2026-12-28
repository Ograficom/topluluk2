@foreach ($comments as $comment)
    @php($r6Ad = $comment->user->displayName())
    @php($r6Begeni = (int) $comment->likes_count)
    <article class="ry" data-ry="{{ $comment->id }}" @if ($comment->pinned_at) data-sabit @endif>
        <a href="{{ route('profiles.show', $comment->user) }}" tabindex="-1" aria-hidden="true"><x-redesign.avatar :user="$comment->user" :size="$comment->parent_id ? 28 : 36" /></a>
        <div class="ry-g">
            @if ($comment->pinned_at)<span class="ry-sabit"><x-redesign.icon name="pin" />Sabitlendi</span>@endif
            <p class="ry-ad"><a href="{{ route('profiles.show', $comment->user) }}">{{ $r6Ad }}</a>@include('reels._rozetler', ['user' => $comment->user])<time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->diffForHumans() }}</time></p>
            @if (filled($comment->body))<div class="ry-metin">{!! \App\Support\SpamWordMask::comment($comment->body, true) !!}</div>@endif
            @if ($comment->video_path)<video class="ry-video" src="{{ $comment->videoUrl() }}#t=0.1" controls playsinline preload="metadata" aria-label="{{ $r6Ad }} videolu yanıtı"></video>@endif
            <div class="ry-eylem">
                @auth
                    <button type="button" data-ry-begen="{{ route('reels.comments.like', $comment) }}" aria-pressed="{{ $comment->viewer_liked ? 'true' : 'false' }}" aria-label="{{ $comment->viewer_liked ? 'Beğeniyi geri al' : 'Beğen' }}"><x-redesign.icon name="heart" /><small data-sayi="{{ $r6Begeni }}">{{ $r6Begeni ?: '' }}</small></button>
                    <button type="button" data-ry-yanitla="{{ $comment->id }}" data-ad="{{ $r6Ad }}" @if ($comment->parent_id && $comment->user->publicUsername()) data-kim="{{ '@'.$comment->user->publicUsername() }}" @endif>Yanıtla</button>
                @else
                    <a href="{{ route('login') }}" aria-label="Beğenmek için giriş yap"><x-redesign.icon name="heart" /><small>{{ $r6Begeni ?: '' }}</small></a>
                    <a href="{{ route('login') }}">Yanıtla</a>
                @endauth
                @if ($canPin && ! $comment->parent_id)<button type="button" data-ry-sabitle="{{ route('reels.comments.pin', $comment) }}">{{ $comment->pinned_at ? 'Sabitlemeyi kaldır' : 'Sabitle' }}</button>@endif
                @if ($comment->canBeDeletedBy(auth()->user()))<button type="button" class="ry-sil" data-ry-sil="{{ route('reels.comments.destroy', $comment) }}" aria-label="{{ $comment->parent_id ? 'Yanıtı' : 'Yorumu' }} sil"><x-redesign.icon name="trash-2" /></button>@endif
            </div>
            @unless ($comment->parent_id)
                <button type="button" class="ry-ac" data-ry-yanitlar aria-expanded="false" data-sayi="{{ (int) $comment->replies_count }}" @if (! $comment->replies_count) hidden @endif>{{ (int) $comment->replies_count }} yanıtı gör</button>
                <div class="ry-alt" data-ry-alt hidden></div>
            @endunless
        </div>
    </article>
@endforeach
