@if (!isset($coauthorList))
@php
    $coauthorList = $post->advertisement_id ? collect() : $post->coauthors;
    if (auth()->check() && $coauthorList->isNotEmpty()) {
        $coauthorList = $coauthorList->reject(fn ($coauthor) => \App\Services\PostCollaboration::blocked(auth()->user(), $coauthor));
    }
@endphp
@endif
@if ($coauthorList->isNotEmpty())
    @if ($avatarsOnly ?? false)
        @foreach ($coauthorList->take(2) as $coauthor)
            <a class="post-coauthor-avatar" href="{{ route('profiles.show', $coauthor) }}" aria-label="{{ $coauthor->displayName() }}" title="{{ $coauthor->displayName() }}" style="position:relative;display:inline-flex;align-items:center;justify-content:center;flex:none;width:32px;height:32px;margin-inline-start:-12px;border:2px solid var(--card,var(--body-bg,#fff));border-radius:50%;box-sizing:border-box;background:var(--chip,#e9edf2);overflow:hidden">
                <img src="{{ $coauthor->avatarUrl() }}" alt="" width="28" height="28" loading="lazy" style="display:block;width:100%;height:100%;object-fit:cover;border-radius:50%">
            </a>
        @endforeach
        @if ($coauthorList->count() > 2)
            <span class="post-coauthor-avatar-count" role="img" aria-label="{{ $coauthorList->count() - 2 }} diğer ortak yazar: {{ $coauthorList->slice(2)->map(fn ($coauthor) => $coauthor->displayName())->implode(', ') }}" title="{{ $coauthorList->slice(2)->map(fn ($coauthor) => $coauthor->displayName())->implode(', ') }}" style="position:relative;display:inline-flex;align-items:center;justify-content:center;flex:none;width:32px;height:32px;margin-inline-start:-12px;border:2px solid var(--card,var(--body-bg,#fff));border-radius:50%;box-sizing:border-box;background:var(--ink,#383d49);color:var(--card,#fff);font-size:11px;font-weight:700;line-height:1">+{{ $coauthorList->count() - 2 }}</span>
        @endif
    @else
        <span class="post-coauthor-label" style="display:inline-flex;align-items:center;gap:4px;flex-wrap:wrap;vertical-align:middle;font-size:13px;color:var(--muted,var(--color-gray));font-weight:400;white-space:normal;overflow:visible;min-width:0">
            <span>ve</span>
            @foreach ($coauthorList as $coauthor)
                <a href="{{ route('profiles.show', $coauthor) }}" style="color:var(--ink,var(--title-color));overflow-wrap:anywhere">{{ $coauthor->displayName() }}</a>
            @endforeach
            <span style="font-size:11px">· Ortak gönderi</span>
        </span>
    @endif
@endif
