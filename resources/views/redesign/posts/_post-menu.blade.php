{{-- Shared post actions in the detail view. --}}
<div class="post-actions-menu r6-owner-post-menu r6-post-card-menu" data-post-actions-menu data-member-post-menu="true" @if ($r6FollowOnly ?? false) data-follow-only @endif @if ($r6MenuHidden ?? false) hidden @endif>
    <button class="idug" type="button" data-post-actions-toggle aria-expanded="false" aria-label="Yazı menüsünü aç"><x-redesign.icon name="ellipsis" /></button>
    <ul class="r6-card-sub-options post-actions-menu__list r6-owner-post-options" data-post-actions-list hidden>
        @include('redesign.posts._post-menu-items', ['post' => $post, 'r6Menu' => true])
        @if ($post->user && auth()->check() && ! auth()->user()->is($post->user))
            <li data-card-unsubscribe-item @unless ($r6Sub ?? false) hidden @endunless><button type="button" data-card-unsubscribe><x-redesign.icon name="user-minus" />Abonelikten çık</button></li>
        @endif
    </ul>
    @include('redesign.posts._post-reaction-template', ['post' => $post])
</div>
