@props(['variant' => 'primary', 'type' => 'button'])
<button type="{{ $type }}" {{ $attributes->class(['oui-btn', 'oui-btn--secondary' => $variant === 'secondary', 'oui-btn--ghost' => $variant === 'ghost']) }}>
    {{ $slot }}
</button>
