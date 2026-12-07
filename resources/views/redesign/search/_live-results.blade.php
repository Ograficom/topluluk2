<a class="ara-live-all" href="{{ route('posts.index', ['q' => $term]) }}"><x-redesign.icon name="arrow-left" /><span>Tüm sonuçları göster</span><x-redesign.icon name="chevron-right" /></a>
@if ($members->isNotEmpty())
    <section class="ara-live-group" aria-label="Kullanıcılar">
        <h3>Kullanıcılar</h3>
        @foreach ($members as $member)
            <a class="ara-live-row" href="{{ route('profiles.show', $member) }}">
                @if ($member->avatar_path)
                    <img class="ara-live-avatar" src="{{ asset('storage/'.$member->avatar_path) }}" alt="" width="34" height="34" loading="lazy">
                @else
                    <span class="ara-live-avatar ara-live-letter" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->displayName(), 0, 1)) }}</span>
                @endif
                <span class="ara-live-text"><b>{{ $member->displayName() }}</b>@if ($member->publicUsername())<small>{{ '@'.$member->publicUsername() }}</small>@endif</span>
            </a>
        @endforeach
    </section>
@endif
@if ($channels->isNotEmpty())
    <section class="ara-live-group" aria-label="Kanallar">
        <h3>Kanallar</h3>
        @foreach ($channels as $channel)
            <a class="ara-live-row" href="{{ route('channels.show', $channel) }}">
                <x-redesign.channel-icon :channel="$channel" :size="34" />
                <span class="ara-live-text"><b>{{ $channel->name }}</b><small>{{ $channel->slug }}</small></span>
            </a>
        @endforeach
    </section>
@endif
@if ($posts->isNotEmpty())
    <section class="ara-live-group" aria-label="Gönderiler">
        <h3>Gönderiler</h3>
        @foreach ($posts as $post)
            <a class="ara-live-row" href="{{ route('posts.show', $post) }}">
                <span class="ara-live-avatar ara-live-file"><x-redesign.icon name="file-text" /></span>
                <span class="ara-live-text"><b>{!! \App\Support\SpamWordMask::render($post->title) !!}</b>@if ($post->channel)<small>{{ $post->channel->name }}</small>@endif</span>
            </a>
        @endforeach
    </section>
@endif
@if ($members->isEmpty() && $channels->isEmpty() && $posts->isEmpty())
    <p class="ara-live-message">Eşleşen sonuç bulunamadı.</p>
@endif
