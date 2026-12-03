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
    @include('r6.sayfa-basi', ['ikon' => 'messages-square', 'baslik' => 'Son yorumlar', 'aciklama' => 'Topluluktaki en yeni yorumlar.'])
    @if (auth()->user()?->is_admin && $comments->isNotEmpty())
        <form action="{{ route('comments.moderate') }}" method="POST" id="latest-comments-moderation-form" class="kart mod-b" style="border-radius:var(--r-card)">
            @csrf
            <label for="latest-comments-action">Seçili yorumlar:</label>
            <span class="girdi"><select id="latest-comments-action" name="action" required><option value="">İşlem seç</option><option value="delete">Sil</option></select><x-redesign.icon name="chevron-down" class="ok" /></span>
            <button class="mavi sag-d" type="submit">Uygula</button>
        </form>
    @endif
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
