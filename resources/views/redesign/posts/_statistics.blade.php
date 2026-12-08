    @php
        $statisticsLikes = (int) ($post->likes_count ?? $post->reactions()->where('type', \App\Models\PostReaction::LIKE)->count());
        $statisticsDislikes = (int) ($post->dislikes_count ?? $post->reactions()->where('type', \App\Models\PostReaction::DISLIKE)->count());
        $statisticsDate = $post->published_at ?? $post->created_at;
        $r6TestViews = (int) ($r6TestViews ?? \App\Support\ViewerState::testViewCount($post));
        $statistics = [
            'views' => [$r6TestViews ? 'Görüntülenme (test dahil)' : 'Görüntülenme', (int) $post->views + $r6TestViews],
            'comments' => ['Yorumlar', (int) ($post->comments_count ?? $post->comments()->count())],
            'ratings' => ['Değerlendirme', $statisticsLikes + $statisticsDislikes],
            'likes' => ['Beğeniler', $statisticsLikes],
            'dislikes' => ['Beğenmeme', $statisticsDislikes],
            'score' => ['Toplam puan', $statisticsLikes - $statisticsDislikes],
        ];
        if ($r6TestViews > 0) {
            $statistics = array_slice($statistics, 0, 1, true) + [
                'real_views' => ['Gerçek görüntülenme', (int) $post->views],
                'test_views' => ['Test görüntülenmeleri', $r6TestViews],
            ] + array_slice($statistics, 1, null, true);
        }
    @endphp
    <dialog id="{{ $r6StatisticsId }}" class="post-statistics-dialog" aria-labelledby="{{ $r6StatisticsId }}-title" aria-describedby="{{ $r6StatisticsId }}-heading">
        <div class="post-statistics__header">
            <div>
                <h2 class="post-statistics-title" id="{{ $r6StatisticsId }}-title">{{ 'Gönderi istatistikleri'.($r6TestViews > 0 ? ' · Test dahil' : '') }}</h2>
                <p class="post-statistics-heading" id="{{ $r6StatisticsId }}-heading">{!! \App\Support\SpamWordMask::render($post->title) !!}</p>
            </div>
            <button class="post-statistics__close" type="button" data-post-statistics-close aria-label="İstatistik penceresini kapat" autofocus>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>
        <dl class="post-statistics__grid">
            @foreach ($statistics as $key => [$label, $value])
                <div class="post-statistics__tile">
                    <dt>{{ $label }}</dt>
                    <dd data-post-stat="{{ $key }}">{{ number_format($value, 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>
        <dl class="post-statistics__details">
            <div class="post-statistics__row">
                <dt>Yazar</dt>
                <dd>
                    @if ($post->user)
                        <a href="{{ route('profiles.show', $post->user) }}" class="post-statistics__author">{{ $post->user->displayName() }}</a>
                        @if ($post->user->hasVerifiedCompanyBadge())<x-company-verified-badge size="14" />@endif
                        @if ($post->user->hasVerifiedBadge())<span class="verify" role="img" aria-label="Doğrulanmış hesap"><x-repost-icon name="verify" size="14" /></span>@endif
                    @else
                        Repost yazarı
                    @endif
                </dd>
            </div>
            <div class="post-statistics__row">
                <dt>Tarih</dt>
                <dd><time datetime="{{ $statisticsDate->toAtomString() }}">{{ $statisticsDate->copy()->locale('tr')->translatedFormat('j F Y') }}</time></dd>
            </div>
        </dl>
    </dialog>
