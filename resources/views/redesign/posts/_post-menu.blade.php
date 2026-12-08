{{-- Shared post actions in the detail view. --}}
<div class="acilir sag-ac post-actions-menu" data-post-actions-menu>
    <button class="idug" type="button" data-post-actions-toggle aria-expanded="false" aria-label="Yazı menüsünü aç"><x-redesign.icon name="ellipsis" /></button>
    <ul class="menu-k post-actions-menu__list r6-owner-post-options" data-post-actions-list hidden>
        @include('redesign.posts._post-menu-items', ['post' => $post, 'r6Menu' => true])
    </ul>
    @include('redesign.posts._post-reaction-template', ['post' => $post])
</div>
