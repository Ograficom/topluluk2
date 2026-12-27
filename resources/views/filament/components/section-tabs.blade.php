<nav class="og-sekme" aria-label="{{ $section['label'] }} sekmeleri" x-data x-init="$el.querySelector('[aria-current]')?.scrollIntoView({ block: 'nearest', inline: 'center' })">
    @foreach ($section['tabs'] as $tab)
        <a href="{{ $tab['url'] }}" @class(['aktif' => $tab['active']]) @if ($tab['active']) aria-current="page" @endif>{{ $tab['label'] }}@if ($tab['waiting'])<span class="og-say">{{ $tab['waiting'] }}</span>@endif</a>
    @endforeach
</nav>
