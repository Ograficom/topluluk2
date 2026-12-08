{{-- Shared post actions in the detail view. --}}
<div class="post-actions-menu r6-owner-post-menu r6-post-card-menu" data-post-actions-menu data-member-post-menu="true">
    <button class="idug" type="button" data-post-actions-toggle aria-expanded="false" aria-label="Yazı menüsünü aç"><x-redesign.icon name="ellipsis" /></button>
    <ul class="r6-card-sub-options post-actions-menu__list r6-owner-post-options" data-post-actions-list hidden>
        @include('redesign.posts._post-menu-items', ['post' => $post, 'r6Menu' => true])
    </ul>
    @include('redesign.posts._post-reaction-template', ['post' => $post])
</div>
