@if (auth()->user()?->isPro() && ! $post->advertisement_id && ! $post->is_spam && $post->is_published && (! $post->is_adult || auth()->user()?->show_adult_content))
<div data-read-aloud hidden style="margin:12px 0;padding:12px;border:1px solid currentColor;border-color:var(--line,#d9d9d9);border-radius:12px;color:inherit">
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <button type="button" data-read-play class="hap" aria-label="Sesli dinle" style="display:inline-flex;align-items:center;gap:6px;padding:8px;min-height:40px;cursor:pointer">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 9v6h4l5 4V5L7 9H3zM16 9a4 4 0 0 1 0 6m2-9a8 8 0 0 1 0 12"/></svg>
            <span>Sesli dinle</span>
        </button>
        <button type="button" data-read-stop hidden style="min-height:40px;padding:6px">Durdur</button>
        <select data-read-rate aria-label="Okuma hızı" style="font:inherit;color:inherit;background:transparent;max-width:100%;min-height:40px">
            @foreach ([0.75,1,1.25,1.5,2] as $rate)
                <option value="{{ $rate }}" @selected($rate === 1)>{{ $rate }}x</option>
            @endforeach
        </select>
        <select data-read-voice aria-label="Türkçe ses" style="font:inherit;color:inherit;background:transparent;max-width:100%;min-height:40px"><option value="">Varsayılan ses</option></select>
    </div>
    <progress data-read-progress value="0" max="1" aria-label="Okuma ilerlemesi" hidden style="width:100%;margin-top:8px;accent-color:#2563eb"></progress>
    <p data-read-status role="status" style="font-size:13px;margin:6px 0 0"></p>
</div>
<script src="{{ asset('assets/js/post-read-aloud.js') }}" defer></script>
@endif
