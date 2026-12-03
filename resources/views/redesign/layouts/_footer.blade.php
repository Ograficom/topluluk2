{{-- Alt bilgi (yeni tasarım): sol sütunun altında. Yıl, sayfalar ve sosyal bağlantılar yönetim panelinden (AppServiceProvider). --}}
<div class="sol-alt footer">
    <nav class="sol-alt-b" aria-label="Alt gezinme">
        @forelse ($footerPages as $page)
            <a href="{{ route('pages.show', $page->slug) }}">{{ $page->title }}</a>
        @empty
            <a href="{{ route('pages.show', 'about') }}">Hakkında</a>
            <a href="{{ route('pages.show', 'rules') }}">Kurallar</a>
            <a href="{{ route('pages.show', 'privacy') }}">Gizlilik</a>
        @endforelse
        <a href="{{ route('contacts') }}">İletişim</a>
        <a href="{{ route('rss.all') }}">RSS</a>
    </nav>
    @php($r6Social = array_filter($footerSocialLinks ?? []))
    @if ($r6Social)
        <nav class="sosyal" aria-label="Sosyal medya">
            @foreach (['instagram' => ['Instagram', 'instagram'], 'telegram' => ['Telegram', 'send'], 'threads' => ['Threads', 'at-sign']] as $network => [$label, $icon])
                @if (filled($footerSocialLinks[$network] ?? null))
                    <a href="{{ $footerSocialLinks[$network] }}" aria-label="{{ $label }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon :name="$icon" /></a>
                @endif
            @endforeach
        </nav>
    @endif
    <span class="telif">{{ $brandName }} &copy;&nbsp;{{ $footerYear }}</span>
</div>
