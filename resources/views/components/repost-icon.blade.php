@props(['name', 'size' => 20, 'class' => ''])
@php
    // Sürüm dosyanın değişme zamanından gelir: sprite'a simge eklenince tarayıcı önbelleği kendiliğinden yenilenir.
    $repostSpriteVersion = @filemtime(public_path('assets/img/icons/sprite.svg')) ?: '20261216';
@endphp

<svg {{ $attributes->merge(['class' => $class]) }} width="{{ $size }}" height="{{ $size }}" aria-hidden="true" focusable="false">
    <use href="{{ asset('assets/img/icons/sprite.svg') . '?v='.$repostSpriteVersion.'#' . $name }}"></use>
</svg>
