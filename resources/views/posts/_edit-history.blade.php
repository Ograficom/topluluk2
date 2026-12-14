@if ($post->is_published && ! $post->is_spam && (! $post->is_adult || auth()->user()?->show_adult_content)
    && \Illuminate\Support\Facades\DB::table('post_edit_histories')->where('post_id', $post->id)->exists())
    <span class="dropdown post-edit-history" data-edit-history-url="{{ route('posts.edit-history', $post) }}">
        <button type="button" class="btn btn-secondary-ghost btn-circle btn-xs post-edit-history-trigger" data-dropdown-toggle aria-expanded="false" aria-label="Düzenleme geçmişini göster" title="Düzenleme geçmişi">
            <svg viewBox="0 0 512 512" width="13" height="13" aria-hidden="true" style="width:13px;height:13px"><path fill="currentColor" d="m29.663 482.25l.087.087a24.85 24.85 0 0 0 17.612 7.342a25.2 25.2 0 0 0 8.1-1.345l142.006-48.172l272.5-272.5A88.832 88.832 0 0 0 344.334 42.039l-272.5 272.5l-48.168 142.002a24.84 24.84 0 0 0 5.997 25.709m337.3-417.584a56.832 56.832 0 0 1 80.371 80.373L411.5 180.873L331.127 100.5ZM99.744 331.884L308.5 123.127l80.373 80.373l-208.757 208.756l-121.634 41.262Z"/></svg>
        </button>
        <ul class="dropdown-menu post-edit-history-menu" aria-label="Düzenleme geçmişi">
            <li class="dropdown-menu-title">Düzenleme geçmişi</li>
            <li class="post-edit-history-status small color-gray" data-edit-history-status aria-live="polite">Yükleniyor…</li>
            <li class="post-edit-history-entries" role="presentation"><ul data-edit-history-entries></ul></li>
            <li class="dropdown-menu-item dropdown-menu-item-sm" data-edit-history-more-row hidden>
                <button type="button" data-edit-history-more>Daha fazla göster</button>
            </li>
        </ul>
    </span>
@endif
