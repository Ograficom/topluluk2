<details class="r6-adult-photo" style="position:relative;width:100%;min-width:0;border-radius:12px;overflow:hidden;background:var(--chip,#eee)">
    <summary style="position:relative;min-height:180px;display:flex;align-items:center;justify-content:center;cursor:pointer;list-style:none;overflow:hidden;background:#454545;color:#fff">
        <img src="{{ $url }}" alt="" aria-hidden="true" loading="lazy" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;filter:blur(48px) brightness(.65);transform:scale(1.2);pointer-events:none">
        <span style="position:relative;display:grid;justify-items:center;gap:8px;font-weight:600"><span>18+ fotoğraf</span><span style="background:#fff;color:#222;border-radius:20px;padding:7px 16px">Göster</span></span>
    </summary>
    <img src="{{ $url }}" alt="{{ $post->title }}" loading="lazy" decoding="async" style="display:block;width:100%;height:auto;object-fit:contain">
</details>
<style>.r6-adult-photo[open]>summary{display:none!important}.r6-adult-photo summary::-webkit-details-marker{display:none}</style>
