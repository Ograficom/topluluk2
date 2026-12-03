@props(['name', 'size' => null])
<svg {{ $attributes->class(['i']) }} @if ($size) width="{{ $size }}" height="{{ $size }}" @endif viewBox="0 0 24 24" aria-hidden="true" focusable="false">{!! \App\Support\RedesignIcons::paths($name) !!}</svg>
