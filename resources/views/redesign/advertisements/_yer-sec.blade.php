{{-- Reklamın yeri: görselli iki düğme. $r6Yer: 'site' ya da 'reels'. Reels seçilince HTML ve video alanları gizlenir, görsel zorunlu olur. --}}
<style>
    .ry-sec{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:0;padding:0;border:0}
    .ry-sec label{position:relative;display:grid;gap:10px;padding:12px;border-radius:16px;background:var(--chip);cursor:pointer}
    .ry-sec input{position:absolute;opacity:0;pointer-events:none}
    .ry-sec label:has(input:checked){background:var(--card);box-shadow:inset 0 0 0 2px var(--accent)}
    .ry-sec label:has(input:focus-visible){outline:2px solid var(--accent);outline-offset:2px}
    .ry-sec svg{display:block;width:100%;height:auto;border-radius:10px;background:var(--page)}
    .ry-sec b{display:block;font:500 15px/20px var(--font)}
    .ry-sec span{display:block;margin-top:2px;font:400 13px/18px var(--font);color:var(--muted)}
    [data-r6f-reklam] .alan[hidden]{display:none}
    @@media (max-width:480px){.ry-sec{gap:8px}.ry-sec label{padding:10px}}
</style>
<div class="alan">
    <div class="et" id="ad-yer-et">Reklamın yeri</div>
    <div class="ry-sec" role="radiogroup" aria-labelledby="ad-yer-et" data-r6f-yer>
        <label>
            <input type="radio" name="placement" value="site" @checked($r6Yer !== 'reels')>
            <svg viewBox="0 0 160 100" aria-hidden="true"><rect x="12" y="12" width="22" height="76" rx="5" fill="var(--line)"/><rect x="42" y="12" width="64" height="34" rx="6" fill="var(--line)"/><rect x="42" y="54" width="64" height="34" rx="6" fill="var(--accent)"/><rect x="114" y="12" width="34" height="44" rx="6" fill="var(--accent)"/><rect x="114" y="64" width="34" height="24" rx="6" fill="var(--line)"/></svg>
            <div><b>Site içi reklam</b><span>Akışta ve sağ sütunda görünür</span></div>
        </label>
        <label>
            <input type="radio" name="placement" value="reels" @checked($r6Yer === 'reels')>
            <svg viewBox="0 0 160 100" aria-hidden="true"><rect x="52" y="6" width="56" height="88" rx="9" fill="#111"/><path d="M75 28v18l15-9z" fill="#fff" opacity=".9"/><rect x="57" y="58" width="46" height="19" rx="5" fill="var(--accent)"/><rect x="60" y="61" width="12" height="13" rx="3" fill="#fff" opacity=".9"/><rect x="75" y="62" width="22" height="4" rx="2" fill="#fff" opacity=".9"/><rect x="75" y="69" width="15" height="4" rx="2" fill="#fff" opacity=".6"/><rect x="58" y="82" width="28" height="4" rx="2" fill="#fff" opacity=".5"/></svg>
            <div><b>Reels içi reklam</b><span>Videoda görselli ve düğmeli kutu açılır</span></div>
        </label>
    </div>
    @error('placement')<p class="hata-m">{{ $message }}</p>@enderror
</div>
@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-r6f-reklam]');
            if (!form?.querySelector('[data-r6f-yer]')) return;
            const sync = () => {
                const reels = form.elements.placement.value === 'reels';
                ['html_code', 'video_url'].forEach(name => { const area = form.elements.namedItem(name)?.closest('.alan'); if (area) area.hidden = reels; });
                form.querySelectorAll('[data-r6f-gorsel-not]').forEach(note => { note.textContent = reels ? 'JPG, PNG, GIF veya WebP · Kare 600×600 önerilir · En fazla 5 MB · Zorunlu' : note.dataset.site; });
                document.querySelectorAll('[data-r6f-on]').forEach(box => { box.hidden = reels; });
                document.querySelectorAll('[data-r6f-on-reels]').forEach(box => { box.hidden = !reels; });
            };
            form.querySelectorAll('[name=placement]').forEach(input => input.addEventListener('change', sync));
            sync();
        })();
    </script>
@endpush
