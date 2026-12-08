@php
    $menuOwner = auth()->user()?->is($post->user) ?? false;
    $menuAdmin = auth()->user()?->is_admin ?? false;
@endphp
<li><a href="{{ route('posts.show', $post) }}#comments"><x-redesign.icon name="bell" />Yorumlar</a></li>
<li><button type="button" data-card-dialog="reactions"><x-redesign.icon name="heart" />Tepki verenler</button></li>
@if ($post->canEdit(auth()->user()))
    <li><a href="{{ route('posts.edit', $post) }}"><x-redesign.icon name="pencil" />Düzenle</a></li>
@endif
@if ($menuOwner && !$post->advertisement_id)
    <li><form action="{{ route('posts.pin', $post) }}" method="POST">@csrf
        <button type="submit"><x-redesign.icon name="pin" />{{ $post->pinned_at ? 'Sabitlemeyi kaldır' : 'Sabitle' }}</button>
    </form></li>
@endif
@if (!$menuOwner && !($menuAdmin && !empty($r6Menu)) && ($r6Menu ?? false))
    <li><button type="button" class="post-report-trigger" data-post-report-open><x-redesign.icon name="flag" />Yazıyı bildir</button></li>
@endif
@if ($menuOwner || $menuAdmin)
    <li><form action="{{ route('posts.destroy', $post) }}" method="POST" class="post-delete-form" onsubmit="return window.confirm('Bu yazıyı kalıcı olarak silmek istediğinizden emin misiniz?');">
        @csrf @method('DELETE')
        <button type="submit" class="post-delete-trigger kirmizi"><x-redesign.icon name="trash-2" />Sil</button>
    </form></li>
@endif
