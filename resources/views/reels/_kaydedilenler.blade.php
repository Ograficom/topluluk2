{{-- Favorilerim sayfasında kaydedilen reels (YouTube, Instagram vb.); yana kaydırılır. --}}
<style>
    .rk-liste{display:flex;gap:8px;padding:0 20px 18px;overflow-x:auto;scroll-snap-type:x proximity;scrollbar-width:thin}
    .rk-bas{padding:16px 20px 12px;font:600 17px/23px var(--font)}
    .rk-liste a{position:relative;display:grid;flex:none;place-items:center;overflow:hidden;width:116px;aspect-ratio:9/16;border-radius:12px;background:#1c1c1d;color:#fff;scroll-snap-align:start}
    .rk-liste img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
    .rk-liste svg{width:26px;height:26px}
    .rk-liste span{position:absolute;inset:auto 0 0;display:-webkit-box;overflow:hidden;-webkit-box-orient:vertical;-webkit-line-clamp:2;padding:24px 8px 0;border-bottom:8px solid rgba(0,0,0,.75);background:linear-gradient(transparent,rgba(0,0,0,.75));font:500 13px/17px var(--font);overflow-wrap:anywhere}
    @@media (max-width:600px){.rk-bas{padding:14px 16px 10px}.rk-liste{padding:0 16px 14px}}
</style>
<section class="kart" aria-labelledby="rk-bas">
    <h2 class="rk-bas" id="rk-bas">Kaydedilen Reels</h2>
    <div class="rk-liste">
        @foreach ($savedReels as $reel)
            <a href="{{ route('reels.index', ['r' => 'reel-'.$reel->id]) }}">
                <x-redesign.icon name="square-play" />
                @if ($reel->thumbnail_url)<img src="{{ $reel->thumbnail_url }}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.remove()">@endif
                <span>{{ $reel->title ?: 'Reels videosu' }}</span>
            </a>
        @endforeach
    </div>
</section>
