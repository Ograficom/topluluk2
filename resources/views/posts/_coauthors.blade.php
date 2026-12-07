@php
    $coauthorList = $post->advertisement_id ? collect() : $post->coauthors;
    if (auth()->check() && $coauthorList->isNotEmpty()) {
        $coauthorList = $coauthorList->reject(fn ($coauthor) => \App\Services\PostCollaboration::blocked(auth()->user(), $coauthor));
    }
@endphp
@if ($coauthorList->isNotEmpty())
    <span style="display:inline-flex;align-items:center;gap:5px;flex-wrap:wrap;vertical-align:middle;font-size:13px;color:var(--muted,var(--color-gray));font-weight:400">
        <span>ve</span>
        @foreach ($coauthorList as $coauthor)
            <a href="{{ route('profiles.show', $coauthor) }}" style="display:inline-flex;align-items:center;gap:4px;color:var(--ink,var(--title-color))">
                <img src="{{ $coauthor->avatarUrl() }}" alt="" width="20" height="20" loading="lazy" style="width:20px;height:20px;object-fit:cover;border-radius:50%">
                <span>{{ $coauthor->displayName() }}</span>
            </a>
        @endforeach
        <span style="font-size:11px">· Ortak gönderi</span>
    </span>
@endif
