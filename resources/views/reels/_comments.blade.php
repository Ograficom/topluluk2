@foreach ($comments as $comment)
    <article class="ry" data-ry="{{ $comment->id }}">
        <a href="{{ route('profiles.show', $comment->user) }}" tabindex="-1" aria-hidden="true"><x-redesign.avatar :user="$comment->user" :size="36" /></a>
        <div>
            <p><a href="{{ route('profiles.show', $comment->user) }}">{{ $comment->user->displayName() }}</a><time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->diffForHumans() }}</time></p>
            <div class="ry-metin">{!! \App\Support\SpamWordMask::comment($comment->body, true) !!}</div>
        </div>
        @if ($comment->canBeDeletedBy(auth()->user()))
            <button type="button" data-ry-sil="{{ route('reels.comments.destroy', $comment) }}" aria-label="Yorumu sil"><x-redesign.icon name="trash-2" /></button>
        @endif
    </article>
@endforeach
