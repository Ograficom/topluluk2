@props(['heading' => null])
<section {{ $attributes->class(['oui-card', 'oui-stack']) }}>
    @isset($heading)
        <h2>{{ $heading }}</h2>
    @endisset
    {{ $slot }}
</section>
