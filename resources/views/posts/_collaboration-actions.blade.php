@auth
    @if (\App\Services\PostCollaboration::eligible($post))
        @php
            $isCollabOwner = (int) auth()->id() === (int) $post->user_id;
            $collabRows = $isCollabOwner ? $post->collaborators()->get() : collect();
            $myCollab = !$isCollabOwner ? $post->collaborators()->where('users.id', auth()->id())->first() : null;
        @endphp
        @if ($isCollabOwner || $myCollab)
            <details @if ($myCollab && !$myCollab->pivot->accepted_at) open @endif style="margin:12px 0;padding:12px;border-radius:12px;background:var(--chip,var(--gray-150,#f0f0f0));color:var(--ink,var(--text-color))">
                <summary style="cursor:pointer;font-size:14px;font-weight:600">Ortak gönderi @if ($isCollabOwner) ({{ $collabRows->count() }}/{{ \App\Services\PostCollaboration::limit(auth()->user()) }}) @endif</summary>
                @if ($errors->has('collaborators'))<p role="alert" style="color:#dc2626">{{ $errors->first('collaborators') }}</p>@endif
                @if ($isCollabOwner)
                    @foreach ($collabRows as $member)
                        <div style="display:flex;align-items:center;gap:8px;margin-top:10px;flex-wrap:wrap">
                            <img src="{{ $member->avatarUrl() }}" alt="" width="28" height="28" @if (\App\Support\AvatarFrame::vars($member, 28)) data-r6-cerceve @endif style="border-radius:50%;object-fit:cover;{{ \App\Support\AvatarFrame::vars($member, 28) }}">
                            <a href="{{ route('profiles.show', $member) }}" style="flex:1">{{ $member->displayName() }}</a>
                            <small>{{ $member->pivot->accepted_at ? 'Kabul edildi' : 'Bekliyor' }}</small>
                            @if (\App\Support\SchemaFeatures::has('post_collaborators', 'role'))
                                <form method="POST" action="{{ route('collaborations.role', [$post, $member->id]) }}">@csrf
                                    <select name="role" onchange="this.form.submit()" aria-label="{{ $member->displayName() }} için rol" style="border-radius:8px;padding:5px 8px;background:var(--card,#fff);color:inherit;border:1px solid var(--line,#ddd)">
                                        <option value="editor" @selected(($member->pivot->role ?? 'editor') !== 'katki')>Editör</option>
                                        <option value="katki" @selected(($member->pivot->role ?? 'editor') === 'katki')>Katkıcı</option>
                                    </select>
                                    <noscript><button type="submit">Kaydet</button></noscript>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('collaborations.remove', [$post, $member->id]) }}">@csrf @method('DELETE')<button type="submit" style="padding:6px 8px;color:#dc2626">Kaldır</button></form>
                        </div>
                    @endforeach
                    @if ($collabRows->count() < \App\Services\PostCollaboration::limit(auth()->user()))
                        <form method="POST" action="{{ route('collaborations.invite', $post) }}" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
                            @csrf
                            <input data-coauthor-suggestions="{{ route('collaborations.suggestions') }}" aria-autocomplete="list" name="collaborators" autocomplete="off" required maxlength="300" placeholder="@kullaniciadi" aria-label="Ortak yazar kullanıcı adı" style="flex:1;min-width:120px;border-radius:8px;padding:8px;background:var(--card,var(--body-bg,#fff));color:inherit;border:1px solid var(--line,var(--border-color,#ddd))">
                            <button type="submit" style="padding:8px 12px;border-radius:20px;background:var(--accent,var(--color-primary,#0866ff));color:#fff">Davet et</button>
                        </form>
                    @endif
                @else
                    <p style="margin:8px 0;font-size:14px">{{ $myCollab->pivot->accepted_at ? 'Bu gönderinin ortak yazarısın.' : 'Bu gönderiye ortak yazar olarak davet edildin.' }}</p>
                    @php $myCollabRole = $myCollab->pivot->role ?? 'editor'; @endphp
                    <p style="margin:0 0 10px;font-size:13px;opacity:.8">Rolün: <b>{{ $myCollabRole === 'katki' ? 'Katkıcı' : 'Editör' }}</b> · {{ $myCollabRole === 'katki' ? 'Yazıda ortak yazar olarak görünürsün, düzenleme yapamazsın.' : 'Yazıda ortak yazar olarak görünür ve yazıyı düzenleyebilirsin.' }}</p>
                    <form method="POST" action="{{ route('collaborations.respond', $post) }}" style="display:flex;gap:8px;flex-wrap:wrap">
                        @csrf
                        @unless ($myCollab->pivot->accepted_at)<button name="decision" value="accept" type="submit" style="padding:8px 12px;border-radius:20px;background:var(--accent,var(--color-primary,#0866ff));color:#fff">Kabul et</button>@endunless
                        <button name="decision" value="{{ $myCollab->pivot->accepted_at ? 'leave' : 'decline' }}" type="submit" style="padding:8px 12px;color:inherit">{{ $myCollab->pivot->accepted_at ? 'Ortak yazarlıktan ayrıl' : 'Reddet' }}</button>
                    </form>
                @endif
            </details>
        @endif
    @endif
@endauth
