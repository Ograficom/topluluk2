@if (auth()->user()?->isPro() && ! $post->advertisement_id && ! $post->is_spam && $post->is_published && (! $post->is_adult || auth()->user()?->show_adult_content))
<style>
.post-audio[hidden],.post-audio [hidden]{display:none!important}
.post-audio{display:flex;flex-direction:column;gap:8px;margin:14px 0 18px;color:inherit;min-width:0}
.post-audio__row{display:flex;align-items:center;gap:8px;min-width:0;flex-wrap:wrap}
.post-audio .post-audio__control{box-sizing:border-box;display:inline-flex;align-items:center;justify-content:center;gap:7px;border:0;border-radius:24px;padding:0 13px;height:36px;min-height:36px;background:rgba(128,128,128,.10);color:inherit;font:inherit;font-size:13px;font-weight:500;line-height:1;cursor:pointer;box-shadow:none;transition:background .15s}
.post-audio .post-audio__control:hover{background:rgba(128,128,128,.19)}
.post-audio .post-audio__control:focus-visible{outline:2px solid #2563eb;outline-offset:2px}
.post-audio .post-audio__play{background:#2563eb;color:#fff;padding-inline:14px}
.post-audio .post-audio__play:hover{background:#1d4ed8}
.post-audio .post-audio__select{position:relative;display:inline-flex;align-items:center;min-width:0}
.post-audio .post-audio__select select{appearance:none;-webkit-appearance:none;max-width:100%;padding-right:29px;display:block;text-overflow:ellipsis}
.post-audio__select>svg{position:absolute;right:10px;pointer-events:none}
.post-audio .post-audio__voice{max-width:170px}
.post-audio .post-audio__voice select{width:100%}
.post-audio__status{font-size:12px;opacity:.72;margin:0!important}
.post-audio__status:empty{display:none}
.post-audio__progress{width:100%;height:4px;accent-color:#2563eb;border:0;border-radius:10px}
@media(max-width:480px){.post-audio__row{gap:6px}.post-audio .post-audio__control{padding-left:10px}.post-audio .post-audio__select select{padding-right:25px}.post-audio .post-audio__voice{max-width:132px}.post-audio .post-audio__play{padding-right:10px}}
</style>
<div class="post-audio" data-read-aloud hidden>
    <div class="post-audio__row">
        <button type="button" data-read-play class="post-audio__control post-audio__play" aria-label="Sesli dinle">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9v6h4l5 4V5L7 9H3zM16 9a4 4 0 0 1 0 6m2-9a8 8 0 0 1 0 12"/></svg>
            <span>Sesli dinle</span>
        </button>
        <button type="button" data-read-stop class="post-audio__control" aria-label="Durdur" title="Durdur" hidden><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="6" width="12" height="12" rx="2"/></svg></button>
        <div class="post-audio__select">
            <select data-read-rate aria-label="Okuma hızı" class="post-audio__control">
                @foreach ([0.75,1,1.25,1.5,2] as $rate)
                    <option value="{{ $rate }}" @selected($rate === 1)>{{ $rate }}x</option>
                @endforeach
            </select>
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </div>
        <div class="post-audio__select post-audio__voice">
            <select data-read-voice aria-label="Türkçe ses" class="post-audio__control"><option value="">Varsayılan ses</option></select>
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </div>
    </div>
    <progress class="post-audio__progress" data-read-progress value="0" max="1" aria-label="Okuma ilerlemesi" hidden></progress>
    <p class="post-audio__status" data-read-status role="status"></p>
</div>
<script src="{{ asset('assets/js/post-read-aloud.js') }}" defer></script>
@endif
