@php
    $menuOwner = auth()->user()?->is($post->user) ?? false;
    $menuAdmin = auth()->user()?->is_admin ?? false;
@endphp
<li><a href="{{ route('posts.show', $post) }}#comments"><x-redesign.icon name="bell" />Yorumlar</a></li>
<li><button type="button" data-card-dialog="reactions"><x-redesign.icon name="heart" />Tepki verenler</button></li>
@if (($r6Menu ?? false) && $post->is_published && $post->audience === 'public' && ! $post->is_adult && ! $post->isProOnly() && ! $post->advertisement_id)
    {{-- Çevrimdışı kaydet (topluluk.js, sw.js okuma önbelleği): tarayıcı destekliyorsa görünür. --}}
    <li hidden data-r6-cevrimdisi-satir><button type="button" data-r6-cevrimdisi="{{ route('posts.show', $post) }}" data-baslik="{{ \Illuminate\Support\Str::limit($post->title, 120) }}"><x-redesign.icon name="save" /><span data-r6-cevrimdisi-yazi>Çevrimdışı kaydet</span></button></li>
@endif
@if ($post->canEdit(auth()->user()))
    <li><a href="{{ route('posts.edit', $post) }}"><x-redesign.icon name="pencil" />Düzenle</a></li>
@endif
@if ($post->canPin(auth()->user()))
    <li><form action="{{ route('posts.pin', $post) }}" method="POST">@csrf
        <button type="submit"><x-redesign.icon name="pin" />{{ $post->pinned_at ? 'Sabitlemeyi kaldır' : 'Sabitle' }}</button>
    </form></li>
@endif
@if (!$menuOwner && !($menuAdmin && !empty($r6Menu)) && ($r6Menu ?? false))
    <li><button type="button" class="post-report-trigger" data-post-report-open><x-redesign.icon name="flag" />Yazıyı bildir</button></li>
@endif
@if ($menuOwner || $menuAdmin)
    <li><form action="{{ route('posts.destroy', $post) }}" method="POST" class="post-delete-form" data-confirm="Bu yazı kalıcı olarak silinecek. Bu işlem geri alınamaz." data-confirm-title="Yazı silinsin mi?" data-confirm-ok="Sil" data-confirm-danger>
        @csrf @method('DELETE')
        <button type="submit" class="post-delete-trigger kirmizi"><x-redesign.icon name="trash-2" />Sil</button>
    </form></li>
@endif
