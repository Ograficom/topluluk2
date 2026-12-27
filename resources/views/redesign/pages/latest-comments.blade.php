@extends('layouts.app')

@section('r6', '1')
@section('title', 'Son yorumlar')

@section('content')
    @php
        $r6AllComments = $comments->getCollection()->flatMap(fn ($c) => collect([$c])->merge($c->replies));
        $r6CommentReactions = \App\Support\Reactions::forComments($r6AllComments->pluck('id'));
        $r6MyCommentReactions = auth()->check()
            ? \App\Models\CommentReaction::query()->whereIn('comment_id', $r6AllComments->pluck('id'))->where('user_id', auth()->id())->get()
                ->mapWithKeys(fn ($r) => [$r->comment_id => \App\Support\Reactions::display($r->emoji)])->all()
            : [];
    @endphp
    <section class="kart bas-k">
        <div class="bk-ic"><h1>Son yorumlar</h1><p>Topluluktaki en yeni yorumlar.</p></div>
        @if (auth()->user()?->is_admin && $comments->isNotEmpty())
            <form action="{{ route('comments.moderate') }}" method="POST" id="latest-comments-moderation-form" style="display:flex;align-items:center;flex-wrap:wrap;gap:10px">
                @csrf
                <label style="position:relative;display:flex;align-items:center;gap:10px">
                    <span style="font:400 14px/20px var(--font);color:var(--muted);white-space:nowrap">Seçili yorumlar:</span>
                    <span style="display:block;width:140px"><select id="latest-comments-action" name="action" required data-r6-secim><option value="">İşlem seç</option><option value="delete">Sil</option></select></span>
                </label>
                <button class="mavi" type="submit">Uygula</button>
            </form>
        @endif
    </section>
    @if ($comments->isNotEmpty())
        <section class="kart yorumlar comments-tree-list">
            @foreach ($comments as $comment)
                @include('posts._comment', ['comment' => $comment, 'post' => $comment->post, 'moderationFormId' => 'latest-comments-moderation-form', 'showPostLink' => true])
            @endforeach
        </section>
    @else
        @include('r6.bos', ['ikon' => 'messages-square', 'baslik' => 'Henüz yorum yok'])
    @endif
    @include('layouts._pagination', ['paginator' => $comments])
@endsection
