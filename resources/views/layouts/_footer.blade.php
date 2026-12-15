<footer class="footer">
    <nav class="footer__menu" aria-label="Alt gezinme">
        <a href="{{ route('contacts') }}" class="footer__menu-link">İletişim</a>
        <a href="{{ route('stats.index') }}" class="footer__menu-link">İstatistikler</a>
        <a href="{{ route('rss.all') }}" class="footer__menu-link">RSS akışı</a>
        <div class="dropdown dropup dropdown-md">
            <button class="btn btn-secondary btn-xs btn-rounded" type="button" data-dropdown-toggle aria-expanded="false" aria-controls="footer-more-menu" aria-label="Diğer bağlantıları aç">
                <x-repost-icon name="more" size="18" class="color-gray" />
            </button>
            <ul class="dropdown-menu dropdown-menu-end" id="footer-more-menu">
                @foreach ($footerPages as $page)
                    <li class="dropdown-menu-item dropdown-menu-item-md">
                        <a href="{{ route('pages.show', $page->slug) }}">{{ $page->title }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    </nav>

    <div class="footer__legal"><small class="color-gray">{{ $brandName }} &copy;&nbsp;{{ $footerYear }}</small></div>

    <nav class="footer__social" aria-label="Sosyal medya">
        @foreach (['instagram' => 'Instagram', 'telegram' => 'Telegram', 'threads' => 'Threads'] as $network => $label)
            <a class="btn btn-sm btn-secondary btn-square" href="{{ filled($footerSocialLinks[$network]) ? $footerSocialLinks[$network] : '#' }}" aria-label="{{ $label }}" @if (filled($footerSocialLinks[$network])) target="_blank" rel="noopener noreferrer" @endif>
                <x-repost-icon :name="$network" size="16" class="color-gray" />
            </a>
        @endforeach
        <a class="btn btn-sm btn-secondary btn-square" href="https://brandfetch.com/ografi.com" aria-label="Brand assets on Brandfetch" target="_blank" rel="noopener">
            <x-repost-icon name="brandfetch" size="16" class="color-gray" />
        </a>
    </nav>

    @include('layouts._store-buttons')
</footer>
