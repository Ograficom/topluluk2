{{-- Yazının serisi: serinin yayındaki bölümleri, bu yazının yeri, önceki / sonraki bölüm. --}}
@php
    $r6Seri = $post->series;
    $r6Bolumler = $r6Seri
        ? $r6Seri->posts()->published()->where('posts.user_id', $r6Seri->user_id)
            ->when(! auth()->user()?->show_adult_content, fn ($query) => $query->where('is_adult', false))
            ->limit(60)->get(['posts.id', 'posts.title', 'posts.slug', 'posts.series_position', 'posts.published_at'])
        : collect();
    if ($r6Seri && ! $r6Bolumler->contains('id', $post->id)) {
        $r6Bolumler = $r6Bolumler->push($post)->sortBy([['series_position', 'asc'], ['id', 'asc']])->values();
    }
    $r6Sira = $r6Bolumler->search(fn ($part) => (int) $part->id === (int) $post->id);
    $r6Onceki = $r6Sira !== false && $r6Sira > 0 ? $r6Bolumler[$r6Sira - 1] : null;
    $r6Sonraki = $r6Sira !== false && $r6Sira < $r6Bolumler->count() - 1 ? $r6Bolumler[$r6Sira + 1] : null;
@endphp
@if ($r6Seri && $r6Bolumler->count() > 1)
    <nav class="r6-seri" aria-label="Seri: {{ $r6Seri->title }}">
        <details class="r6-seri-kutu" @if ($r6Bolumler->count() <= 6) open @endif>
            <summary>
                <span class="r6-seri-ikon"><x-redesign.icon name="layers" /></span>
                <span class="r6-seri-ad"><small>Seri · {{ $r6Sira + 1 }}/{{ $r6Bolumler->count() }}</small><b>{{ $r6Seri->title }}</b></span>
                <x-redesign.icon name="chevron-down" class="r6-seri-ok" />
            </summary>
            <ol class="r6-seri-liste">
                @foreach ($r6Bolumler as $r6Bolum)
                    <li @class(['simdiki' => (int) $r6Bolum->id === (int) $post->id])>
                        <span class="r6-seri-no">{{ $loop->iteration }}</span>
                        @if ((int) $r6Bolum->id === (int) $post->id)
                            <span aria-current="page">{{ $r6Bolum->title }}</span>
                        @else
                            <a href="{{ route('posts.show', $r6Bolum) }}">{{ $r6Bolum->title }}</a>
                        @endif
                    </li>
                @endforeach
            </ol>
            <a class="r6-seri-tumu" href="{{ route('series.show', $r6Seri) }}">Serinin sayfası<x-redesign.icon name="arrow-right" /></a>
        </details>
        @if ($r6Onceki || $r6Sonraki)
            <div class="r6-seri-gecis">
                @if ($r6Onceki)
                    <a class="r6-seri-onceki" href="{{ route('posts.show', $r6Onceki) }}" rel="prev"><x-redesign.icon name="chevron-left" /><span><small>Önceki bölüm</small><b>{{ $r6Onceki->title }}</b></span></a>
                @else
                    <span></span>
                @endif
                @if ($r6Sonraki)
                    <a class="r6-seri-sonraki" href="{{ route('posts.show', $r6Sonraki) }}" rel="next"><span><small>Sonraki bölüm</small><b>{{ $r6Sonraki->title }}</b></span><x-redesign.icon name="chevron-right" /></a>
                @endif
            </div>
        @endif
    </nav>
@endif
