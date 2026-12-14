@props(['eyebrow' => null])
@if ($eyebrow)
    <p style="margin:0 0 8px;font-size:13px;line-height:18px;font-weight:500;color:#0B5DD7;" class="og-link">{{ $eyebrow }}</p>
@endif
<h1 class="og-h1" style="margin:0 0 12px;font-size:26px;line-height:33px;font-weight:700;letter-spacing:-.5px;color:#000000;">{{ $slot }}</h1>
