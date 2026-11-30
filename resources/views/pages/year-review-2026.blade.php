@extends('layouts.app')

@section('title', $review['review_title'])
@section('description', \Illuminate\Support\Str::limit($review['review_intro'], 155))

@section('content')
<style>
    .ografi-review{--rv-ink:#192b44;--rv-muted:#61738b;--rv-surface:#fff;--rv-border:#e3ebf5;display:grid;gap:16px;min-width:0;color:var(--rv-ink);overflow-wrap:anywhere}
    [data-theme="dark"] .ografi-review{--rv-ink:#eaf2ff;--rv-muted:#a5b6cb;--rv-surface:#192333;--rv-border:#304058}
    .ografi-review__hero{position:relative;isolation:isolate;overflow:hidden;display:grid;gap:14px;padding:clamp(24px,5vw,44px);border-radius:20px;background:radial-gradient(ellipse at 100% 0,#397bc0 0%,transparent 55%),linear-gradient(145deg,#0b2a56,#123b73 66%,#245ca0);color:#fff}
    .ografi-review__hero:after{content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;background:radial-gradient(circle at 87% 19%,#fff9 0 1px,transparent 3px),radial-gradient(circle at 70% 36%,#fff7 0 1px,transparent 3px),radial-gradient(circle at 95% 63%,#fff6 0 2px,transparent 4px)}
    .ografi-review__back{display:inline-flex;align-items:center;gap:7px;justify-self:start;color:#e2efff;font-size:13px;text-decoration:none}
    .ografi-review__eyebrow{font-size:12px;font-weight:700;letter-spacing:.13em;color:#c0ddff;text-transform:uppercase}
    .ografi-review__year{font-size:clamp(65px,13vw,112px);font-weight:850;letter-spacing:-.065em;line-height:.95;color:#e1f8ff;text-shadow:0 0 32px #6cc5ff55}
    .ografi-review h1{font-size:clamp(23px,4vw,34px);font-weight:750;line-height:1.2;margin:0;color:#fff}
    .ografi-review__hero p{margin:0;font-size:15px;line-height:1.7;color:#e4efff;white-space:pre-line}
    .ografi-review__panel{border:1px solid var(--rv-border);background:var(--rv-surface);border-radius:16px;padding:clamp(16px,4vw,26px)}
    .ografi-review__panel h2{font-size:20px;line-height:1.3;margin:0 0 16px;color:var(--rv-ink);font-weight:750}
    .ografi-review__stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,135px),1fr));gap:10px}
    .ografi-review__stat{display:grid;gap:6px;min-width:0;border:1px solid var(--rv-border);padding:16px 12px;border-radius:12px}
    .ografi-review__stat strong{font-size:clamp(22px,4vw,32px);font-weight:800;line-height:1.1;color:#2879d8}
    [data-theme="dark"] .ografi-review__stat strong{color:#8dc5ff}
    .ografi-review__stat span,.ografi-review__date{color:var(--rv-muted);font-size:13px}
    .ografi-review__date{display:inline-flex;align-items:center;gap:5px;font-weight:650;line-height:1.4;color:#216bc4;margin-bottom:3px}
    [data-theme="dark"] .ografi-review__date{color:#8dc5ff}
    .ografi-review__timeline{display:grid;gap:0}
    .ografi-review__entry{position:relative;padding:0 0 24px 22px;margin-left:5px;border-left:2px solid var(--rv-border)}
    .ografi-review__entry:last-child{padding-bottom:0;border-left-color:transparent}
    .ografi-review__entry:before{content:"";position:absolute;left:-6px;top:6px;width:10px;height:10px;border-radius:50%;background:#368af0;box-shadow:0 0 0 4px var(--rv-surface)}
    .ografi-review__entry h3{font-size:17px;line-height:1.4;margin:4px 0 7px;font-weight:700;color:var(--rv-ink)}
    .ografi-review__entry p,.ografi-review__closing{font-size:14px;line-height:1.7;margin:0;color:var(--rv-muted);white-space:pre-line}
    .ografi-review__closing{font-size:15px}
    .ografi-review__home{display:inline-flex;align-items:center;justify-content:center;gap:8px;background:#1969d9;color:white;border-radius:10px;text-decoration:none;font-size:14px;font-weight:650;padding:12px 17px;margin-top:18px}
    .ografi-review a:focus-visible{outline:2px solid #68b2ff;outline-offset:3px}
</style>
<article class="ografi-review">
    <header class="ografi-review__hero">
        <a class="ografi-review__back" href="{{ route('posts.index') }}"><span aria-hidden="true">←</span> Ana sayfaya dön</a>
        <span class="ografi-review__eyebrow">Ografi · Bir yılın hikâyesi</span>
        <span class="ografi-review__year" aria-hidden="true">2026</span>
        <h1>{{ $review['review_title'] }}</h1>
        <p>{{ $review['review_intro'] }}</p>
    </header>
    @if (! empty($review['review_stats']))
        <section class="ografi-review__panel">
            <h2>Rakamlarla 2026</h2>
            <div class="ografi-review__stats">
                @foreach ($review['review_stats'] as $stat)
                    <div class="ografi-review__stat">
                        <strong>{{ $stat['value'] ?? '' }}</strong>
                        <span>{{ $stat['label'] ?? '' }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
    @if (! empty($review['review_milestones']))
        <section class="ografi-review__panel">
            <h2>Yılın öne çıkan gelişmeleri</h2>
            <div class="ografi-review__timeline">
                @foreach ($review['review_milestones'] as $milestone)
                    <div class="ografi-review__entry">
                        @if (filled($milestone['date'] ?? null))
                            <time class="ografi-review__date" datetime="{{ $milestone['date'] }}">{{ \Carbon\CarbonImmutable::parse($milestone['date'])->locale('tr')->isoFormat('D MMMM') }}</time>
                        @elseif (filled($milestone['period'] ?? null))
                            <span class="ografi-review__date">{{ $milestone['period'] }}</span>
                        @endif
                        <h3>{{ $milestone['title'] ?? '' }}</h3>
                        <p>{{ $milestone['description'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
    <section class="ografi-review__panel">
        <h2>2027’ye birlikte</h2>
        <p class="ografi-review__closing">{{ $review['review_closing'] }}</p>
        <a class="ografi-review__home" href="{{ route('posts.index') }}">Ografi’yi keşfet <span aria-hidden="true">→</span></a>
    </section>
</article>
@endsection
