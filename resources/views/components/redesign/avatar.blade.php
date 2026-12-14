@props(['user' => null, 'size' => 40, 'name' => null])
@php
    $avatarUrl = $user?->avatarUrl();
    $hasImage = $avatarUrl && ! str_ends_with($avatarUrl, 'noavatar.png');
    $label = $name ?? $user?->displayName() ?? 'OgraFi';
    $palette = ['#3D7A5E', '#B5562B', '#6A55C2', '#2C6CB0', '#FF6B3D', '#8A6D1F', '#C2416B', '#1F7A8C'];
    $colour = $palette[crc32((string) ($user?->id ?? $label)) % count($palette)];
    $letter = mb_strtoupper(mb_substr(trim($label), 0, 1)) ?: 'O';
    // PRO çerçevesi (Ayarlar > Tasarım): yerleşimi değiştirmeyen halka + parıltı (topluluk.css .r6-cerceve).
    $frame = $user instanceof \App\Models\User ? $user->avatarFrameColor() : null;
    $frameStyle = $frame ? ';--cv:'.$frame.';--cs:'.(int) $size.'px' : '';
@endphp
@if ($hasImage)
    <img {{ $attributes->class(['yav', 'r6-cerceve' => $frame]) }} src="{{ $avatarUrl }}" alt="" width="{{ $size }}" height="{{ $size }}" loading="lazy" style="width:{{ $size }}px;height:{{ $size }}px{{ $frameStyle }}">
@else
    <span {{ $attributes->class(['yav', 'harf', 'r6-cerceve' => $frame]) }} style="background:{{ $colour }};width:{{ $size }}px;height:{{ $size }}px;font-size:{{ max(11, round($size * 0.39)) }}px{{ $frameStyle }}" aria-hidden="true">{{ $letter }}</span>
@endif
