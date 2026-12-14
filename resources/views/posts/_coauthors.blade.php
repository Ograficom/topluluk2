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
            <a class="post-coauthor-avatar" href="{{ route('profiles.show', $coauthor) }}" aria-label="{{ $coauthor->displayName() }}" title="{{ $coauthor->displayName() }}" style="position:relative;display:inline-flex;align-items:center;justify-content:center;flex:none;width:40px;height:40px;margin-inline-start:-17px;border:2px solid var(--card,var(--body-bg,#fff));border-radius:50%;box-sizing:border-box;background:var(--chip,#e9edf2);overflow:hidden">
                <img src="{{ $coauthor->avatarUrl() }}" alt="" width="36" height="36" loading="lazy" @if (\App\Support\AvatarFrame::vars($coauthor, 36)) data-r6-cerceve @endif style="display:block;width:100%;height:100%;object-fit:cover;border-radius:50%;{{ \App\Support\AvatarFrame::vars($coauthor, 36) }}">
            </a>
        @endforeach
        @if ($coauthorList->count() > 2)
            <span class="post-coauthor-avatar-count" role="img" aria-label="{{ $coauthorList->count() - 2 }} diğer ortak yazar: {{ $coauthorList->slice(2)->map(fn ($coauthor) => $coauthor->displayName())->implode(', ') }}" title="{{ $coauthorList->slice(2)->map(fn ($coauthor) => $coauthor->displayName())->implode(', ') }}" style="position:relative;display:inline-flex;align-items:center;justify-content:center;flex:none;width:40px;height:40px;margin-inline-start:-17px;border:2px solid var(--card,var(--body-bg,#fff));border-radius:50%;box-sizing:border-box;background:var(--ink,#383d49);color:var(--card,#fff);font-size:11px;font-weight:700;line-height:1">+{{ $coauthorList->count() - 2 }}</span>
        @endif
        @if ($post->channel)
            <a class="post-coauthor-channel" href="{{ route('channels.show', $post->channel) }}" aria-label="{{ $post->channel->name }}" title="{{ $post->channel->name }}" style="position:relative;z-index:2;display:inline-flex;align-items:center;justify-content:center;align-self:flex-end;flex:none;width:26px;height:26px;margin-inline-start:-13px;border:1px solid var(--card,var(--body-bg,#fff));border-radius:50%;box-sizing:border-box;background:var(--chip,#e9edf2);overflow:hidden">
                @if ($post->channel->image_path)
                    <img src="{{ asset('storage/'.$post->channel->image_path) }}" alt="" width="24" height="24" loading="lazy" style="display:block;width:100%;height:100%;object-fit:cover;border-radius:50%">
                @else
                    <span aria-hidden="true" style="font-size:12px;font-weight:600;line-height:1;color:var(--ink,var(--title-color,#333))">{{ mb_strtoupper(mb_substr((string) $post->channel->name, 0, 1)) }}</span>
                @endif
            </a>
        @endif
    @else
        <span class="post-coauthor-label" style="display:inline-flex;align-items:center;gap:5px;flex-wrap:wrap;vertical-align:middle;font:inherit;color:inherit;white-space:normal;overflow:visible;min-width:0">
            @foreach ($coauthorList as $coauthor)
                <span class="post-coauthor-divider" aria-hidden="true" style="display:inline-block;flex:none;width:1px;height:0.9em;background:currentColor;opacity:0.35;margin-inline:2px;border-radius:1px"></span>
                <span class="post-coauthor-name" style="display:inline-flex;align-items:center;gap:4px;min-width:0;overflow:visible;white-space:normal;font:inherit;color:inherit">
                    <a href="{{ route('profiles.show', $coauthor) }}" style="font:inherit;color:inherit;overflow-wrap:anywhere">{{ $coauthor->displayName() }}</a>
                    @if ($coauthor->isPro())<span class="pro-r" title="Pro üye">PRO</span>@endif
                    <x-redesign.dogrulama :user="$coauthor" />
                </span>
            @endforeach
        </span>
    @endif
@endif
