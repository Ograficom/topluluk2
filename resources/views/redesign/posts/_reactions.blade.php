{{-- Tepki satırı: emoji hapları (çoktan aza, senin tepkin mavi) ve "+" seçici. Giriş yapmamışa hapler giriş sayfasına götürür. --}}
@php
    $r6Summary = $r6Summary ?? \App\Support\ViewerState::reactions((int) $post->id);
    $r6Mine = null;
    if (auth()->check()) {
        $r6MineRow = $post->relationLoaded('reactions')
            ? $post->reactions->firstWhere('user_id', auth()->id())
            : $post->reactions()->where('user_id', auth()->id())->first();
        $r6Mine = $r6MineRow ? \App\Support\Reactions::display($r6MineRow->emoji, $r6MineRow->type) : null;
    }
@endphp
<div class="tepkiler" data-r6-tepki data-r6-viewers="{{ route('posts.reaction-viewers', $post) }}" data-r6-benim="{{ $r6Mine }}" data-r6-ozet='@json($r6Summary)'>
    @auth
        <form class="tepki" action="{{ route('posts.reactions.store', ['post' => $post, 'type' => 'like']) }}" method="POST">
            @csrf
            @foreach ($r6Summary as $item)
                <button type="submit" name="emoji" value="{{ $item['emoji'] }}" data-emo="{{ $item['emoji'] }}" @class(['secili' => $item['emoji'] === $r6Mine]) aria-pressed="{{ $item['emoji'] === $r6Mine ? 'true' : 'false' }}" aria-label="{{ $item['emoji'] }} {{ $item['count'] }}">@include('posts._reaction-symbol', ['emoji' => $item['emoji']]){{ \App\Support\CompactNumber::format($item['count']) }}</button>
            @endforeach
            <button type="button" class="tepki-ekle" aria-label="Tepki ekle" aria-haspopup="dialog"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18.5 3v5M21 5.5h-5m4.863 4.937a9 9 0 0 1-4.707 9.546a9 9 0 0 1-10.52-1.619a9 9 0 0 1-1.62-10.52a9 9 0 0 1 9.547-4.707m1.619 12.045a4.5 4.5 0 0 1-6.364 0M9.75 9.75c0 .414-.168.75-.375.75S9 10.164 9 9.75S9.168 9 9.375 9s.375.336.375.75m-.375 0h.008v.015h-.008Zm5.625 0c0 .414-.168.75-.375.75s-.375-.336-.375-.75s.168-.75.375-.75s.375.336.375.75m-.375 0h.008v.015h-.008z"/></svg></button>
        </form>
    @else
        <span class="tepki">
            @foreach ($r6Summary as $item)
                <a href="{{ route('login') }}" data-emo="{{ $item['emoji'] }}" aria-label="{{ $item['emoji'] }} {{ $item['count'] }}, tepki vermek için giriş yap">@include('posts._reaction-symbol', ['emoji' => $item['emoji']]){{ \App\Support\CompactNumber::format($item['count']) }}</a>
            @endforeach
            <a class="tepki-ekle" href="{{ route('login') }}" aria-label="Tepki vermek için giriş yap"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18.5 3v5M21 5.5h-5m4.863 4.937a9 9 0 0 1-4.707 9.546a9 9 0 0 1-10.52-1.619a9 9 0 0 1-1.62-10.52a9 9 0 0 1 9.547-4.707m1.619 12.045a4.5 4.5 0 0 1-6.364 0M9.75 9.75c0 .414-.168.75-.375.75S9 10.164 9 9.75S9.168 9 9.375 9s.375.336.375.75m-.375 0h.008v.015h-.008Zm5.625 0c0 .414-.168.75-.375.75s-.375-.336-.375-.75s.168-.75.375-.75s.375.336.375.75m-.375 0h.008v.015h-.008z"/></svg></a>
        </span>
    @endauth
</div>
