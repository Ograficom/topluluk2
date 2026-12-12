{{-- Yazının anketi (PostPollService). Oy verince, anket bitince ya da yazının sahibine sonuçlar görünür;
     öncesinde seçenekler düğmedir. Oy, sayfa yenilenmeden gönderilir (ozellikler.js), betik yoksa form çalışır. --}}
@php
    $r6Anket = $post->relationLoaded('poll') ? $post->poll : $post->poll()->with('options')->first();
@endphp
@if ($r6Anket)
    @php
        $r6Anket->loadMissing('options');
        $r6Ben = auth()->user();
        $r6Oyum = $r6Anket->voteOf($r6Ben);
        $r6Bitti = $r6Anket->isClosed();
        $r6Sahip = $r6Ben && (int) $r6Ben->id === (int) $post->user_id;
        $r6SonucGoster = $r6Oyum || $r6Bitti || $r6Sahip;
        $r6Toplam = max(0, (int) $r6Anket->votes_count);
        $r6EnCok = (int) $r6Anket->options->max('votes_count');
        $r6Kimlik = 'r6-anket-'.$r6Anket->id;
    @endphp
    <section class="r6-anket" data-r6-anket aria-labelledby="{{ $r6Kimlik }}">
        <div class="r6-anket-bas" id="{{ $r6Kimlik }}"><x-redesign.icon name="chart-pie" /><span>{{ $r6Anket->question ?: 'Anket' }}</span></div>
        @if ($r6SonucGoster)
            <ul class="r6-anket-sonuc" role="list">
                @foreach ($r6Anket->options as $r6Secenek)
                    @php
                        $r6Oran = $r6Toplam > 0 ? (int) round($r6Secenek->votes_count / $r6Toplam * 100) : 0;
                        $r6Benim = $r6Oyum && (int) $r6Oyum->post_poll_option_id === (int) $r6Secenek->id;
                    @endphp
                    <li @class(['secilen' => $r6Benim, 'onde' => $r6Toplam > 0 && (int) $r6Secenek->votes_count === $r6EnCok]) style="--r6-oran: {{ $r6Oran }}%">
                        <span class="r6-anket-metin">{{ $r6Secenek->text }}@if ($r6Benim)<x-redesign.icon name="circle-check" /><span class="sr-only"> (senin oyun)</span>@endif</span>
                        <b>%{{ $r6Oran }}</b>
                    </li>
                @endforeach
            </ul>
        @elseif ($r6Ben)
            <form class="r6-anket-form" method="POST" action="{{ route('posts.poll.vote', $post) }}" data-r6-anket-form>
                @csrf
                @foreach ($r6Anket->options as $r6Secenek)
                    <button type="submit" class="r6-anket-secenek" name="option" value="{{ $r6Secenek->id }}">{{ $r6Secenek->text }}</button>
                @endforeach
            </form>
        @else
            <div class="r6-anket-form">
                @foreach ($r6Anket->options as $r6Secenek)
                    <a class="r6-anket-secenek" href="{{ route('login') }}" rel="nofollow">{{ $r6Secenek->text }}</a>
                @endforeach
            </div>
        @endif
        <p class="r6-anket-alt">
            <span>{{ number_format($r6Toplam, 0, ',', '.') }} oy</span>
            @if ($r6Bitti)
                <span>Sona erdi</span>
            @elseif ($r6Anket->closes_at)
                <span><time datetime="{{ $r6Anket->closes_at->toAtomString() }}">{{ $r6Anket->closes_at->locale('tr')->diffForHumans(['parts' => 1, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }}</time> kaldı</span>
            @endif
            @if (! $r6Ben && ! $r6Bitti)<span>Oy vermek için <a href="{{ route('login') }}" rel="nofollow">giriş yap</a></span>@endif
            @if ($r6Sahip && ! $r6Oyum && ! $r6Bitti)<span>Sonuçları yazı sahibi olarak görüyorsun</span>@endif
        </p>
    </section>
@endif
