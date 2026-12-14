{{-- Küçük etiket. tone: accent | green | red | gray --}}
@props(['tone' => 'accent'])
@php
    [$bg, $fg] = match ($tone) {
        'green' => ['#E6F4E8', '#30B03D'],
        'red' => ['#FDECEC', '#D93A3A'],
        'gray' => ['#F2F2F2', '#595959'],
        default => ['#EAF3FF', '#0B5DD7'],
    };
@endphp
<span style="display:inline-block;padding:4px 10px;border-radius:20px;background:{{ $bg }};color:{{ $fg }};font-size:12px;line-height:16px;font-weight:500;">{{ $slot }}</span>
