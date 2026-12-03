@props(['channel' => null, 'size' => null])
@if ($channel?->image_path)
    <img {{ $attributes->class(['kav']) }} src="{{ asset('storage/'.$channel->image_path) }}" alt="" loading="lazy" @if ($size) style="width:{{ $size }}px;height:{{ $size }}px" @endif>
@else
    <span {{ $attributes->class(['kav', 'yok']) }} aria-hidden="true" @if ($size) style="width:{{ $size }}px;height:{{ $size }}px" @endif>{{ mb_strtoupper(mb_substr((string) ($channel?->name ?? 'O'), 0, 1)) }}</span>
@endif
