@php
    $directoryViewer = auth()->user();
    $directoryFollowing = $directoryViewer ? \App\Support\ViewerState::followingIds() : [];
    $directorySubscribed = $directoryViewer ? \App\Support\ViewerState::channelIds() : [];
@endphp

@foreach (['members' => ['Kullanıcılar', $searchMembers ?? null], 'channels' => ['Kanallar', $searchChannels ?? null]] as $kind => [$heading, $results])
    @if ($results && ($results->isNotEmpty() || $results->currentPage() > 1))
        <section class="kart ara-directory" data-r6-daha-k aria-labelledby="ara-directory-{{ $kind }}">
            <h2 id="ara-directory-{{ $kind }}">{{ $heading }}</h2>
            <div class="ara-directory-list">
                @foreach ($results as $item)
                    @php
                        $isMember = $kind === 'members';
                        $href = $isMember ? route('profiles.show', $item) : route('channels.show', $item);
                        $subscribed = in_array((int) $item->id, $isMember ? $directoryFollowing : $directorySubscribed, true);
                        $on = $isMember ? 'Takiptesin' : 'Abonesin';
                        $off = $isMember ? 'Takip et' : 'Abone ol';
                    @endphp
                    <div class="kanal-s ara-directory-row" @if ($loop->iteration > 2) hidden data-r6-gizli @endif>
                        <a href="{{ $href }}" tabindex="-1" aria-hidden="true">
                            @if ($isMember)
                                <x-redesign.avatar :user="$item" :size="42" class="kav" />
                            @else
                                <x-redesign.channel-icon :channel="$item" :size="42" />
                            @endif
                        </a>
                        <div>
                            <b><a href="{{ $href }}">{{ $isMember ? $item->displayName() : $item->name }}</a>@if ($isMember) <x-redesign.dogrulama :user="$item" />@endif</b>
                            <span>{{ $isMember ? ($item->publicUsername() ? '@'.$item->publicUsername() : '') : $item->slug }}</span>
                        </div>
                        @if (! $isMember || ! $directoryViewer || ! $directoryViewer->is($item))
                            @if ($directoryViewer?->hasVerifiedEmail())
                                <form action="{{ $isMember ? route('users.follow', $item) : route('channels.subscribe', $item) }}" method="POST" data-r6-gecis data-r6-alan="{{ $isMember ? 'following' : 'subscribed' }}" data-r6-durum="{{ $subscribed ? '1' : '0' }}" data-r6-acik="{{ $on }}" data-r6-kapali="{{ $off }}">
                                    @csrf
                                    <button type="submit" @class(['hap', 'abone', 'oldu' => $subscribed]) aria-pressed="{{ $subscribed ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><x-redesign.icon name="check" class="acik-i" /><span class="yazi-t">{{ $subscribed ? $on : $off }}</span></button>
                                </form>
                            @elseif (! $directoryViewer)
                                <a class="hap abone" href="{{ route('login') }}">{{ $off }}</a>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
            @if ($results->count() > 2)
                <button type="button" class="ara-directory-more" data-r6-daha>Daha fazlasını göster <x-redesign.icon name="chevron-down" /></button>
            @endif
            @if ($results->hasPages())
                <nav class="ara-directory-pages" aria-label="{{ $heading }} sayfaları">
                    @if ($results->previousPageUrl())<a href="{{ $results->previousPageUrl() }}">Önceki</a>@endif
                    @if ($results->nextPageUrl())<a href="{{ $results->nextPageUrl() }}">Sonraki sonuçlar <x-redesign.icon name="chevron-right" /></a>@endif
                </nav>
            @endif
        </section>
    @endif
@endforeach
