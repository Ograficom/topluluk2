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
<div class="tepkiler" data-r6-tepki data-r6-benim="{{ $r6Mine }}" data-r6-ozet='@json($r6Summary)'>
    @auth
        <form class="tepki" action="{{ route('posts.reactions.store', ['post' => $post, 'type' => 'like']) }}" method="POST">
            @csrf
            @foreach ($r6Summary as $item)
                <button type="submit" name="emoji" value="{{ $item['emoji'] }}" data-emo="{{ $item['emoji'] }}" @class(['secili' => $item['emoji'] === $r6Mine]) aria-pressed="{{ $item['emoji'] === $r6Mine ? 'true' : 'false' }}" aria-label="{{ $item['emoji'] }} {{ $item['count'] }}"><i class="emo">{{ $item['emoji'] }}</i>{{ \App\Support\CompactNumber::format($item['count']) }}</button>
            @endforeach
            <button type="button" class="tepki-ekle" aria-label="Tepki ekle" aria-haspopup="dialog"><x-redesign.icon name="plus" /></button>
        </form>
    @else
        <span class="tepki">
            @foreach ($r6Summary as $item)
                <a href="{{ route('login') }}" data-emo="{{ $item['emoji'] }}" aria-label="{{ $item['emoji'] }} {{ $item['count'] }}, tepki vermek için giriş yap"><i class="emo">{{ $item['emoji'] }}</i>{{ \App\Support\CompactNumber::format($item['count']) }}</a>
            @endforeach
            <a class="tepki-ekle" href="{{ route('login') }}" aria-label="Tepki vermek için giriş yap"><x-redesign.icon name="plus" /></a>
        </span>
    @endauth
</div>
