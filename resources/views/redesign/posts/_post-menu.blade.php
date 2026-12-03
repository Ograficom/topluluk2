{{-- Yazı sayfasındaki "⋯" menüsü: düzenle, bildir, sil. Açılıp kapanması posts/show'daki betikte ([data-post-actions-*]). --}}
<div class="acilir sag-ac post-actions-menu" data-post-actions-menu>
    <button class="idug" type="button" data-post-actions-toggle aria-expanded="false" aria-label="Yazı menüsünü aç"><x-redesign.icon name="ellipsis" /></button>
    <ul class="menu-k post-actions-menu__list" data-post-actions-list hidden>
        @if (auth()->user()?->is($post->user) || auth()->user()?->is_admin)
            <li><a href="{{ route('posts.edit', $post) }}"><x-redesign.icon name="pencil" />Yazıyı düzenle</a></li>
        @endif
        <li><button type="button" class="post-report-trigger" data-post-report-open><x-redesign.icon name="flag" />Yazıyı bildir</button></li>
        @if (auth()->user()?->is($post->user) || auth()->user()?->is_admin)
            <li>
                <form action="{{ route('posts.destroy', $post) }}" method="POST" class="post-delete-form" onsubmit="return window.confirm('Bu yazıyı kalıcı olarak silmek istediğinizden emin misiniz?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="post-delete-trigger kirmizi"><x-redesign.icon name="trash-2" />Yazıyı sil</button>
                </form>
            </li>
        @endif
    </ul>
</div>
