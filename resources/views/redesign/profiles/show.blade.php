@extends('layouts.app')

@section('r6', '1')
@section('title', $user->displayName())
@section('description', \Illuminate\Support\Str::limit(trim(strip_tags($user->bio ?: $user->signature ?: ($user->displayName().' — OgraFi '.($user->editorialRoleLabel() ?: 'topluluk üyesi').'. Yazılarını ve profilini keşfedin.'))), 160, ''))
@section('canonical', route('profiles.show', $user))
@section('og_type', 'profile')
@section('seo_image', $user->avatarUrl())


@section('content')
    @php
        \App\Support\ViewerState::prime($posts->pluck('id'));
        $joinedAt = $user->created_at->copy()->timezone('Europe/Istanbul')->startOfDay();
        $today = now('Europe/Istanbul')->startOfDay();
        $membershipDays = max(0, (int) $joinedAt->diffInDays($today, false));
        $r6Since = $today->gte($joinedAt->copy()->addMonthNoOverflow())
            ? $joinedAt->locale('tr')->translatedFormat('F Y').'’den beri'
            : ($membershipDays === 0 ? 'bugün katıldı' : $membershipDays.' gün önce katıldı');
        $r6ShowScore = ! (\App\Models\ReputationSetting::current()->exclude_company_accounts && $user->is_company);
        $r6Me = auth()->check() && auth()->id() === $user->id;
        $r6Tab = in_array(request('sekme'), ['yazilar', 'yorumlar', 'hakkinda'], true) ? request('sekme') : (request()->has('comments_page') ? 'yorumlar' : 'yazilar');
    @endphp

    @if ($r6Me && ($errors->has('avatar') || $errors->has('cover')))
        <div class="kart" style="padding:12px 16px;color:var(--red)">{{ $errors->first('avatar') ?: $errors->first('cover') }}</div>
    @endif
    @if ($r6Me)
        <style>
            .profil .r6-avatar-upload{z-index:5}
            .profil .r6-avatar-upload .r6-avatar-edit{position:absolute;display:grid;place-items:center;box-sizing:border-box;border:2px solid var(--card,#fff);padding:0;width:30px;height:30px;min-width:30px;min-height:30px;inset:auto -3px 2px auto;transform:none;border-radius:50%;background:var(--chip,#f1f1f1);color:var(--ink,#222);box-shadow:0 2px 5px #00000014;outline:none;transition:background .15s,transform .15s;touch-action:manipulation}
            .profil .r6-avatar-upload .r6-avatar-edit:active{transform:scale(.94)}
            .profil .r6-avatar-upload .r6-avatar-edit:focus-visible{outline:2px solid var(--accent,#0062f5);outline-offset:2px}
            .profil .r6-avatar-upload .r6-avatar-edit[aria-expanded="true"]{background:var(--accent,#0062f5);color:#fff}
            .profil .r6-avatar-upload .r6-avatar-edit:hover:not([aria-expanded="true"]){background:var(--line,#e5e5e5)}
            .profil .r6-avatar-upload .r6-avatar-edit svg{display:block;width:15px;height:15px;filter:none;flex:none}
            .r6-avatar-options[hidden]{display:none!important}
            .r6-avatar-options{position:fixed;inset:auto;margin:0;z-index:10000;display:flex;flex-direction:column;gap:2px;width:min(210px,calc(100vw - 24px));padding:5px;box-sizing:border-box;background:var(--card,#fff);color:var(--ink,#171717);border:1px solid var(--line,#e4e4e4);border-radius:12px;box-shadow:0 5px 20px #0002;text-align:left}
            .r6-avatar-options button{display:flex;align-items:center;gap:10px;width:100%;min-height:38px;padding:7px 10px;box-sizing:border-box;border:0;border-radius:7px;background:transparent;color:inherit;text-align:left;font:400 13px/18px var(--font,inherit);cursor:pointer}
            .r6-avatar-options button:hover,.r6-avatar-options button:focus-visible{background:var(--chip,#f1f1f1)}
            .r6-avatar-options button svg{width:17px;height:17px;flex:none}
            .r6-avatar-options button span{flex:1;min-width:0}
            .r6-avatar-options button b{font-size:9px;line-height:16px;padding:0 5px;border-radius:4px;color:#fff;background:#0062f5}
            .r6-avatar-options button:last-child svg{color:#0062f5}
            .r6-avatar-options .r6-avatar-motion-icon{display:block;width:24px;height:24px;object-fit:cover;flex:0 0 24px;margin-inline:-3.5px;border-radius:50%;clip-path:circle(50%);overflow:hidden}
            html[data-theme=dark] .r6-avatar-options{background:#24262b;color:#f5f5f5}
            @media(max-width:480px){.r6-avatar-options button{min-height:42px}}
            .r6-avatar-viewer{position:fixed;inset:0;margin:0;width:100%;height:100%;height:100dvh;max-width:none;max-height:none;box-sizing:border-box;border:0;border-radius:0;padding:clamp(48px,8vh,72px) 16px;background:#000;color:#fff;overflow:hidden}
            .r6-avatar-viewer[open]{display:grid;place-items:center}
            .r6-avatar-viewer::backdrop{background:#000}
            .r6-avatar-viewer img{display:block;width:auto;height:auto;max-width:min(100%,1100px);max-height:100%;object-fit:contain;border-radius:0;min-width:0;min-height:0;grid-area:1/1}
            .r6-avatar-viewer button{position:absolute;z-index:2;top:max(16px,env(safe-area-inset-top));right:max(16px,env(safe-area-inset-right));display:grid;place-items:center;margin:0;padding:0;border:1px solid #ffffff18;border-radius:50%;width:42px;height:42px;background:#242424;color:#fff;cursor:pointer}
            .r6-avatar-viewer button:hover{background:#383838}
            .r6-avatar-viewer button:focus-visible{outline:2px solid #fff;outline-offset:3px}
            .r6-avatar-viewer button svg{width:22px;height:22px}
            html:has(.r6-avatar-viewer[open]),html:has(.r6-avatar-viewer[open]) body{overflow:hidden!important;overscroll-behavior:none}
            @media(max-width:600px){.r6-avatar-viewer{padding:60px 10px}.r6-avatar-viewer button{width:38px;height:38px}}
        </style>
        <dialog class="r6-avatar-viewer" aria-label="Profil fotoğrafı" data-avatar-viewer>
            <button type="button" data-avatar-view-close aria-label="Kapat"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->displayName() }} profil fotoğrafı">
        </dialog>
        <script>
        (() => {
            const init = () => {
                const form = document.querySelector('.r6-avatar-upload');
                if (!form || form.dataset.avatarMenuReady) return;
                form.dataset.avatarMenuReady = '1';
                const toggle = form.querySelector('[data-avatar-menu-toggle]');
                const menu = form.querySelector('.r6-avatar-options');
                const viewer = document.querySelector('[data-avatar-viewer]');
                const still = form.querySelector('[data-avatar-still]');
                const motion = form.querySelector('[data-avatar-motion]');
                document.body.append(menu);
                const close = () => {menu.hidden = true;toggle.setAttribute('aria-expanded','false');};
                const position = () => {
                    if(menu.hidden)return;
                    const anchor=form.getBoundingClientRect();
                    const viewport=window.visualViewport;
                    const leftEdge=viewport?.offsetLeft || 0, topEdge=viewport?.offsetTop || 0;
                    const rightEdge=leftEdge+(viewport?.width || window.innerWidth), bottomEdge=topEdge+(viewport?.height || window.innerHeight);
                    const gap=8;
                    if(anchor.bottom<topEdge || anchor.top>bottomEdge){close();return;}
                    const width=menu.offsetWidth, height=menu.offsetHeight;
                    const left=Math.max(leftEdge+gap,Math.min(anchor.left,rightEdge-width-gap));
                    const below=anchor.bottom+gap;
                    const top=below+height<=bottomEdge-gap?below:Math.max(topEdge+gap,Math.min(anchor.top-height-gap,bottomEdge-height-gap));
                    menu.style.left=left+'px';menu.style.top=top+'px';
                };
                toggle.addEventListener('click',()=>{const opening=menu.hidden;menu.hidden=!opening;toggle.setAttribute('aria-expanded',String(opening));if(opening)position();});
                document.addEventListener('click',e=>{if(!form.contains(e.target)&&!menu.contains(e.target))close();});
                window.addEventListener('resize',position,{passive:true});
                window.addEventListener('scroll',position,{passive:true,capture:true});
                window.visualViewport?.addEventListener('resize',position,{passive:true});
                document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!menu.hidden){close();toggle.focus();}});
                menu.querySelector('[data-avatar-view]').addEventListener('click',()=>{close();if(!viewer.open)viewer.showModal();});
                viewer.querySelector('[data-avatar-view-close]').addEventListener('click',()=>viewer.close());
                viewer.addEventListener('click',e=>{if(e.target===viewer)viewer.close();});
                viewer.addEventListener('close',()=>toggle.focus({preventScroll:true}));
                menu.querySelectorAll('[data-avatar-pick]').forEach(button=>button.addEventListener('click',()=>{
                    const input=button.dataset.avatarPick==='motion'?motion:still;
                    if(!input)return;
                    close(); input.disabled=false; input.value='';input.click();
                }));
                menu.querySelector('[data-ad-pro-open]')?.addEventListener('click',close);
                [still,motion].filter(Boolean).forEach(input=>input.addEventListener('change',()=>{
                    if(!input.files.length)return;
                    [still,motion].filter(Boolean).forEach(other=>{other.disabled=other!==input;});
                    form.requestSubmit();
                }));
            };
            if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
        })();
        </script>
    @endif
    @auth
        @unless ($r6Me)
            <style>
                .profile-report-dialog{position:fixed;inset:0;width:min(546px,calc(100vw - 32px));max-width:calc(100vw - 32px);height:fit-content;max-height:calc(100dvh - 32px);overflow:auto;margin:auto;padding:20px 21px 32px;border:0;border-radius:28px;background:var(--card,#fff);color:var(--ink,#111);box-sizing:border-box;box-shadow:none;text-align:left}
                .profile-report-dialog::backdrop{background:#0008;backdrop-filter:blur(9px)}
                .profile-report-dialog header{position:static;display:flex;align-items:center;justify-content:space-between;gap:12px;width:100%;height:auto;min-height:34px;margin:0 0 30px;padding:0;background:transparent;box-shadow:none;box-sizing:border-box}
                .profile-report-dialog header h2{margin:0;padding:0;font-size:18px;font-weight:600;line-height:24px}
                .profile-report-dialog header button{display:grid;place-items:center;width:34px;height:34px;min-width:34px;border:0;border-radius:50%;padding:0;margin:0;background:var(--chip,#f1f1f1);color:var(--ink,#111);cursor:pointer}
                .profile-report-dialog header svg{width:18px;height:18px}
                .profile-report-dialog form{display:block;width:100%;margin:0;padding:0}
                .profile-report-dialog fieldset{display:block;width:100%;border:0;padding:0;margin:0;min-width:0;box-sizing:border-box}
                .profile-report-dialog legend{display:block;width:100%;font-size:18px;line-height:24px;margin:0 0 14px;padding:0}
                .profile-report-dialog .profile-report-option{display:flex;align-items:center;justify-content:flex-start;gap:9px;width:100%;height:42px;min-height:42px;margin:0;padding:0;box-sizing:border-box;font-size:16px;line-height:22px;cursor:pointer}
                .profile-report-dialog .profile-report-option span{display:block;margin:0;padding:0;line-height:22px}
                .profile-report-dialog .profile-report-option input{appearance:none;-webkit-appearance:none;width:19px;height:19px;flex:0 0 19px;box-sizing:border-box;margin:0;padding:0;border:1px solid var(--line,#e3e3e3);border-radius:50%;background:var(--chip,#f1f1f1);cursor:pointer}
                .profile-report-dialog .profile-report-option input:checked{border:5px solid var(--accent,#0860dd);background:var(--card,#fff)}
                .profile-report-option input:focus-visible,.profile-report-dialog button:focus-visible{outline:2px solid var(--accent,#0860dd);outline-offset:3px}
                .profile-report-dialog .profile-report-actions{display:flex;align-items:center;justify-content:flex-end;width:100%;margin:18px 0 0;padding:0}
                .profile-report-dialog button[type=submit]{display:inline-flex;align-items:center;justify-content:center;text-align:center;width:126px;min-width:126px;height:44px;min-height:44px;box-sizing:border-box;margin:0;padding:0 17px;border:0;border-radius:999px;background:var(--accent,#0860dd);color:#fff;font:600 16px/1 var(--font,inherit);cursor:pointer}
                .profile-report-dialog button,.profile-report-dialog .profile-report-option,.profile-report-dialog .profile-report-option input{transition:background-color .16s ease,border-color .16s ease,transform .14s ease,filter .16s ease;touch-action:manipulation;-webkit-tap-highlight-color:transparent}
                .profile-report-dialog .profile-report-option{border-radius:9px}
                @media(hover:hover) and (pointer:fine){
                    .profile-report-dialog header button:hover{background:var(--line,#e5e5e5)}
                    .profile-report-dialog button[type=submit]:hover{filter:brightness(.92)}
                    .profile-report-dialog .profile-report-option:hover{background:var(--chip,#f1f1f1)}
                    .profile-report-dialog .profile-report-option:hover input:not(:checked){border-color:var(--accent,#0860dd)}
                }
                .profile-report-dialog header button:active,.profile-report-dialog button[type=submit]:active{transform:scale(.95);filter:brightness(.88)}
                .profile-report-dialog .profile-report-option:active{background:var(--chip,#f1f1f1)}
                .profile-report-dialog .profile-report-option:active input{transform:scale(.85)}
                @media(prefers-reduced-motion:reduce){.profile-report-dialog button,.profile-report-dialog .profile-report-option,.profile-report-dialog .profile-report-option input{transition:none}.profile-report-dialog button:active,.profile-report-dialog .profile-report-option:active input{transform:none}}
                html:has(.profile-report-dialog[open]),html:has(.profile-report-dialog[open]) body{overflow:hidden!important;overscroll-behavior:none}
                @media(max-width:600px){.profile-report-dialog{padding:18px 18px 22px;border-radius:22px}.profile-report-dialog header{margin-bottom:20px}.profile-report-dialog .profile-report-option{height:38px;min-height:38px;font-size:15px}}
            </style>
            <dialog class="profile-report-dialog" id="profile-report-dialog" aria-labelledby="profile-report-title">
                <header><h2 id="profile-report-title">Şikayet etmek</h2><button type="button" data-profile-report-close aria-label="Kapat"><x-redesign.icon name="x" /></button></header>
                <form method="POST" action="{{ route('users.report', $user) }}">
                    @csrf
                    <fieldset>
                        <legend>Bir neden seçin</legend>
                        <label class="profile-report-option"><input type="radio" name="reason" value="unsolicited_email" checked required><span>İstenmeyen e-posta</span></label>
                        <label class="profile-report-option"><input type="radio" name="reason" value="insult" ><span>Hakaret</span></label>
                        <label class="profile-report-option"><input type="radio" name="reason" value="legal_violation" ><span>Kanun ihlali</span></label>
                        <label class="profile-report-option"><input type="radio" name="reason" value="pornographic_content" ><span>Pornografik içerik</span></label>
                        <label class="profile-report-option"><input type="radio" name="reason" value="violence" ><span>Şiddet</span></label>
                        <label class="profile-report-option"><input type="radio" name="reason" value="copyright" ><span>Telif hakkı</span></label>
                        <label class="profile-report-option"><input type="radio" name="reason" value="misrepresentation" ><span>Yanlış beyan</span></label>
                        <label class="profile-report-option"><input type="radio" name="reason" value="politics" ><span>Politika</span></label>
                        <label class="profile-report-option"><input type="radio" name="reason" value="neuro_content" ><span>Nöro içerik</span></label>
                        <label class="profile-report-option"><input type="radio" name="reason" value="other" ><span>Diğer</span></label>
                    </fieldset>
                    <div class="profile-report-actions"><button type="submit">Gönder</button></div>
                </form>
            </dialog>
            <script>
                document.addEventListener('click', function (event) {
                    const dialog = document.getElementById('profile-report-dialog');
                    if (!dialog) return;
                    const open = event.target.closest('[data-profile-report-open]');
                    if (open) {
                        const menu = open.closest('.menu-k');
                        if (menu) {
                            menu.hidden = true;
                            menu.parentElement.querySelector('[data-r6-ac]')?.setAttribute('aria-expanded', 'false');
                        }
                        if (!dialog.open) dialog.showModal();
                    }
                    if (event.target.closest('[data-profile-report-close]') || event.target === dialog) dialog.close();
                });
            </script>
        @endunless
    @endauth
    @auth
        <style>
            .profile-qr-dialog{position:fixed;inset:0;width:min(546px,calc(100vw - 32px));max-width:calc(100vw - 32px);height:fit-content;max-height:calc(100dvh - 32px);margin:auto;padding:21px 21px 82px;border:0;border-radius:26px;background:var(--card,#fff);color:var(--ink,#111);box-sizing:border-box;text-align:center;overflow:auto;box-shadow:none}
            .profile-qr-dialog::backdrop{background:#0008;backdrop-filter:blur(9px)}
            .profile-qr-dialog .qr-heading{display:flex;justify-content:flex-end;align-items:center;margin:0 0 21px;padding:0}
            .profile-qr-dialog .qr-close{display:grid;place-items:center;width:34px;height:34px;min-width:34px;margin:0;padding:0;border:0;border-radius:50%;background:var(--chip,#f1f1f1);color:var(--ink,#111);cursor:pointer}
            .profile-qr-dialog .qr-close svg{width:19px;height:19px}
            .profile-qr-dialog .qr-card{display:flex;flex-direction:column;align-items:center;width:min(290px,100%);padding:10px 10px 20px;margin:0 auto;box-sizing:border-box;border-radius:26px;background:#fff;color:#111;box-shadow:0 5px 34px #00000012}
            .profile-qr-dialog .qr-image{display:grid;place-items:center;width:100%;aspect-ratio:1;background:#fff;color:#000}
            .profile-qr-dialog .qr-image svg{width:100%;height:100%;display:block;color:#000}
            .profile-qr-dialog .qr-name{max-width:100%;font-size:19px;font-weight:600;line-height:24px;overflow-wrap:anywhere;margin:-5px 0 0}
            .profile-qr-dialog .qr-actions{display:flex;align-items:center;justify-content:center;gap:16px;margin:32px 0 0;flex-wrap:wrap}
            .profile-qr-dialog .qr-action{display:inline-flex;align-items:center;justify-content:center;gap:10px;height:51px;padding:0 20px;margin:0;border:0;border-radius:999px;background:var(--chip,#f1f1f1);color:var(--ink,#111);font:600 16px/1 var(--font,inherit);text-decoration:none;cursor:pointer;box-sizing:border-box}
            .profile-qr-dialog .qr-action svg{width:21px;height:21px;flex:none}
            .profile-qr-dialog button,.profile-qr-dialog .qr-action{transition:background-color .16s,transform .14s,color .16s;touch-action:manipulation}
            .profile-qr-dialog button:active,.profile-qr-dialog .qr-action:active{transform:scale(.95)}
            .profile-qr-dialog .qr-action.is-copied{color:var(--accent,#0860dd)}
            .profile-qr-dialog button:focus-visible,.profile-qr-dialog .qr-action:focus-visible{outline:2px solid var(--accent,#0860dd);outline-offset:3px}
            .profile-qr-dialog .qr-action:disabled{opacity:.5;cursor:not-allowed}
            @media(hover:hover){.profile-qr-dialog .qr-close:hover,.profile-qr-dialog .qr-action:hover{background:var(--line,#e5e5e5)}}
            html:has(.profile-qr-dialog[open]),html:has(.profile-qr-dialog[open]) body{overflow:hidden!important;overscroll-behavior:none}
            @media(max-width:600px){.profile-qr-dialog{padding:16px 16px 38px;border-radius:22px}.profile-qr-dialog .qr-card{width:min(270px,100%)}.profile-qr-dialog .qr-actions{gap:10px;margin-top:24px}.profile-qr-dialog .qr-action{height:46px;padding:0 16px;font-size:14px}}
            @media(prefers-reduced-motion:reduce){.profile-qr-dialog button,.profile-qr-dialog .qr-action{transition:none}.profile-qr-dialog button:active,.profile-qr-dialog .qr-action:active{transform:none}}
        </style>
        @php
            $profileQrUrl = route('profiles.show', $user);
            $profileQrSvg = \App\Support\RedesignData::profileQrSvg($profileQrUrl);
            $profileQrLabel = preg_replace('#^https?://#i', '', $profileQrUrl);
        @endphp
        <dialog class="profile-qr-dialog" id="profile-qr-dialog" aria-label="Profil QR kodu" data-profile-url="{{ $profileQrUrl }}">
            <div class="qr-heading"><button type="button" class="qr-close" data-profile-qr-close aria-label="Kapat"><x-redesign.icon name="x" /></button></div>
            <div class="qr-card">
                @if ($profileQrSvg)
                    <div class="qr-image" role="img" aria-label="Profil bağlantısının QR kodu">{!! $profileQrSvg !!}</div>
                @else
                    <p>QR kodu oluşturulamadı.</p>
                @endif
                <div class="qr-name">{{ $profileQrLabel }}</div>
            </div>
            <div class="qr-actions">
                <button class="qr-action" type="button" data-profile-qr-copy><x-redesign.icon name="link" /><span>Bağlantı</span></button>
                <button class="qr-action" type="button" data-profile-qr-download @disabled(! $profileQrSvg)><svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M5 17v4h14v-4"/></svg><span>QR kodu</span></button>
            </div>
        </dialog>
        <script>
            (() => {
                const dialog = document.getElementById('profile-qr-dialog');
                if (!dialog) return;
                const copy = dialog.querySelector('[data-profile-qr-copy]');
                const download = dialog.querySelector('[data-profile-qr-download]');
                let copiedTimer;
                document.addEventListener('click', function(event) {
                    if (event.target.closest('[data-profile-qr-open]') && !dialog.open) dialog.showModal();
                    if (event.target.closest('[data-profile-qr-close]') || event.target === dialog) dialog.close();
                });
                copy.addEventListener('click', async () => {
                    try {
                        await navigator.clipboard.writeText(dialog.dataset.profileUrl);
                        copy.classList.add('is-copied');
                        copy.querySelector('span').textContent = 'Kopyalandı';
                        clearTimeout(copiedTimer);
                        copiedTimer = setTimeout(() => {
                            copy.classList.remove('is-copied');
                            copy.querySelector('span').textContent = 'Bağlantı';
                        }, 1600);
                    } catch {
                        const input = document.createElement('input');
                        input.value = dialog.dataset.profileUrl;
                        input.readOnly = true;
                        input.style.cssText = 'position:absolute;left:12px;bottom:12px;width:calc(100% - 24px)';
                        dialog.append(input);
                        input.focus();
                        input.select();
                        input.addEventListener('blur', () => input.remove(), {once:true});
                    }
                });
                download.addEventListener('click', () => {
                    const source = dialog.querySelector('.qr-image svg');
                    if (!source) return;
                    const svg = source.cloneNode(true);
                    svg.setAttribute('xmlns','http://www.w3.org/2000/svg');
                    const blob = new Blob([new XMLSerializer().serializeToString(svg)], {type:'image/svg+xml;charset=utf-8'});
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = 'ografi-profil-qr.svg';
                    dialog.append(link);
                    link.click();
                    link.remove();
                    setTimeout(() => URL.revokeObjectURL(url), 1500);
                });
            })();
        </script>
    @endauth
    @php
        $profileNotesReady = \Illuminate\Support\Facades\Schema::hasColumns('users', ['profile_note', 'profile_note_color', 'profile_note_audience', 'profile_note_days', 'profile_note_is_spam']);
        $activeProfileNote = $profileNotesReady && ($profileNoteVisible ?? false) && $user->profile_note_expires_at && $user->profile_note_expires_at->isFuture() ? $user->profile_note : null;
        $editableProfileNote = $activeProfileNote;
        $noteSegments = $activeProfileNote ? app(\App\Services\ProfileNoteSpamFilter::class)->segments($activeProfileNote) : [];
        $hasMaskedNote = collect($noteSegments)->contains('masked', true);
        $noteBubbleHtml = implode('', array_map(static function (array $segment): string {
            if (!$segment['masked']) return e($segment['text']);
            $width = min(120, max(18, (int) $segment['length'] * 7));
            return '<span class="note-spam-mask" role="img" aria-label="Sansürlü kelime" style="width:'.$width.'px"><canvas data-note-censor-canvas width="'.($width * 2).'" height="30" aria-hidden="true"></canvas></span>';
        }, $noteSegments));
        $noteEmojiGroups = collect([['name' => 'Sık kullanılanlar', 'items' => ['😀', '😂', '🥰', '😍', '😉', '😊', '🤔', '👍', '❤️', '🔥', '🎉', '🙏', '👏', '🥳', '😎', '😭', '🤣', '💙', '✨', '🙌']]])
            ->concat(collect(config('redesign.reactions.groups', []))->except('Popüler')->map(fn ($items, $name) => ['name' => $name, 'items' => $items])->values())
            ->filter(fn ($group) => !empty($group['items']))->values();
        $noteColors = ['theme' => 'Tema', 'white' => 'Beyaz', 'yellow' => 'Sarı', 'pink' => 'Pembe', 'purple' => 'Mor', 'blue' => 'Mavi', 'green' => 'Yeşil', 'peach' => 'Turuncu', 'dark' => 'Koyu'];
        $validNoteColor = fn ($value) => is_string($value) && (array_key_exists($value, $noteColors) || preg_match('/^#[0-9a-fA-F]{6}$/D', $value));
        $savedNoteColor = $activeProfileNote && $validNoteColor($user->profile_note_color) ? $user->profile_note_color : 'theme';
        $noteColor = old('profile_note_color', $savedNoteColor);
        if (!$validNoteColor($noteColor)) $noteColor = 'theme';
        $customNoteStyle = function (string $value): string {
            if (!preg_match('/^#[0-9a-fA-F]{6}$/D', $value)) return '';
            $rgb = array_map('hexdec', str_split(substr($value, 1), 2));
            $linear = array_map(fn ($n) => ($n /= 255) <= 0.04045 ? $n / 12.92 : (($n + 0.055) / 1.055) ** 2.4, $rgb);
            $light = .2126 * $linear[0] + .7152 * $linear[1] + .0722 * $linear[2];
            return '--note-bg:'.$value.';--note-ink:'.($light > .179 ? '#111111' : '#ffffff');
        };
        $noteAudience = old('profile_note_audience', $activeProfileNote ? $user->profile_note_audience : 'public') === 'friends' ? 'friends' : 'public';
        $noteDays = max(1, min(10, (int) old('profile_note_days', $activeProfileNote ? $user->profile_note_days : 1)));
    @endphp
    @if ($profileNotesReady && ($activeProfileNote || $r6Me))
        <style>
            .profil .buyuk-k .profile-thought{position:absolute;z-index:4;left:0;bottom:calc(100% + 34px);width:max-content;max-width:min(240px,calc(100vw - 48px));min-width:90px;box-sizing:border-box;padding:9px 13px;border:0;border-radius:16px;background:var(--card,#fff);color:var(--ink,#111);box-shadow:0 2px 12px #00000018;font:500 13px/1.4 var(--font,inherit);text-align:center;overflow:visible;overflow-wrap:anywhere;white-space:normal}
            .profil .buyuk-k .profile-thought::before,.profil .buyuk-k .profile-thought::after{content:"";position:absolute;border-radius:50%;background:inherit;pointer-events:none}
            .profil .buyuk-k .profile-thought::before{width:13px;height:13px;left:35px;bottom:-6px}
            .profil .buyuk-k .profile-thought::after{width:7px;height:7px;left:44px;bottom:-12px}
            html[data-theme=dark] .profil .buyuk-k .profile-thought{background:#252527;color:#f7f7f7}
            .profile-thought .note-spam-mask{display:inline-block;height:15px;max-width:100%;vertical-align:middle;overflow:hidden;line-height:0}
            .profile-thought .note-spam-mask canvas{display:block;width:100%;height:100%}
            .profil .buyuk-k .profile-thought-placeholder{display:inline;color:inherit;font:inherit}
            .profil .buyuk-k .profile-thought-prompt{display:inline;color:inherit;font:inherit;opacity:.65;white-space:nowrap}
            .profil .buyuk-k .profile-thought[hidden]{display:none!important}
            .profil .buyuk-k .profile-thought.has-note-hide{padding-right:31px}
            .profil .buyuk-k .profile-thought-edit{display:inline;padding:0;margin:0;border:0;background:transparent;color:inherit;font:inherit;cursor:pointer;text-align:center;white-space:normal;overflow-wrap:anywhere}
            .profil .buyuk-k .profile-thought-hide{position:absolute;top:3px;right:4px;display:grid;place-items:center;width:23px;height:23px;padding:0;margin:0;border:0;border-radius:50%;background:transparent;color:inherit;opacity:.65;cursor:pointer;touch-action:manipulation;transition:opacity .15s,background-color .15s,transform .15s}
            .profil .buyuk-k .profile-thought-hide svg{display:block;width:14px;height:14px}
            .profil .buyuk-k .profile-thought-hide:hover{opacity:1;background:#8882}
            .profil .buyuk-k .profile-thought-hide:active{transform:scale(.9)}
            .profil .buyuk-k .profile-thought-hide:focus-visible,.profil .buyuk-k .profile-thought-edit:focus-visible{outline:2px solid var(--accent,#0860dd);outline-offset:2px}
            .profil .buyuk-k button.profile-thought{cursor:pointer;transition:transform .15s}
            .profil .buyuk-k button.profile-thought:active{transform:scale(.96)}
            .profil .buyuk-k button.profile-thought:focus-visible{outline:2px solid var(--accent);outline-offset:3px}
            [data-note-color="white"]{--note-bg:#fff;--note-ink:#191919}
            [data-note-color="yellow"]{--note-bg:#f9df83;--note-ink:#28210f}
            [data-note-color="pink"]{--note-bg:#ffc8ce;--note-ink:#352024}
            [data-note-color="purple"]{--note-bg:#d6c5fa;--note-ink:#292039}
            [data-note-color="blue"]{--note-bg:#c4e3ff;--note-ink:#182c40}
            [data-note-color="green"]{--note-bg:#ccebd4;--note-ink:#193324}
            [data-note-color="peach"]{--note-bg:#ffd8b8;--note-ink:#3b261a}
            [data-note-color="dark"]{--note-bg:#27272a;--note-ink:#fafafa}
            [data-note-color="theme"]{--note-bg:var(--card,#fff);--note-ink:var(--ink,#111)}
            .profil .buyuk-k .profile-thought[data-note-color],html[data-theme=dark] .profil .buyuk-k .profile-thought[data-note-color]{background:var(--note-bg);color:var(--note-ink)}
            .profile-note-dialog{position:fixed;inset:0;margin:auto;width:min(560px,calc(100vw - 28px));max-width:calc(100vw - 28px);height:fit-content;max-height:calc(100dvh - 28px);overflow:auto;border:0;border-radius:30px;padding:24px;box-sizing:border-box;background:var(--note-bg,var(--card,#fff));color:var(--note-ink,var(--ink,#111));transition:background-color .18s,color .18s}
            .profile-note-dialog::backdrop{background:#0008;backdrop-filter:blur(8px)}
            .profile-note-dialog [hidden]{display:none!important}
            .profile-note-dialog .note-head{display:flex;align-items:center;gap:12px;margin:0 0 24px}
            .profile-note-dialog .note-head .note-identity{flex:1;min-width:0}
            .profile-note-dialog .note-name{font-size:16px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
            .profile-note-dialog .note-sub{display:flex;align-items:center;gap:7px;flex-wrap:wrap;font-size:13px;line-height:20px}
            .profile-note-dialog .note-sub>span{opacity:.7}
            .profile-note-dialog button{font:inherit;color:inherit;cursor:pointer;touch-action:manipulation;transition:background-color .15s,transform .15s}
            .profile-note-dialog button:active{transform:scale(.96)}
            .profile-note-dialog button:focus-visible{outline:2px solid var(--accent,#0860dd);outline-offset:2px}
            .profile-note-dialog .note-icon{display:inline-grid;place-items:center;width:36px;height:36px;min-width:36px;padding:0;margin:0;border:0;border-radius:50%;background:transparent}
            .profile-note-dialog .note-close{background:#8882}
            .profile-note-dialog .note-delete{background:#8882}
            .profile-note-dialog svg{width:19px;height:19px;flex:none}
            .profile-note-dialog textarea{display:block;box-sizing:border-box;width:100%;min-height:140px;padding:0;margin:0;border:0;border-radius:0;background:transparent;color:inherit;font:400 18px/1.5 var(--font,inherit);resize:none;box-shadow:none;outline:none}
            .profile-note-dialog textarea::placeholder{color:inherit;opacity:.52}
            .profile-note-dialog .note-info{display:flex;justify-content:flex-end;margin:8px 0 16px;font-size:12px;opacity:.7}
            .profile-note-dialog .note-actions{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
            .profile-note-dialog .note-spacer{flex:1}
            .profile-note-dialog .note-pill{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:40px;padding:0 13px;border:0;border-radius:999px;background:#8882;font-size:13px;font-weight:600;white-space:nowrap}
            .profile-note-dialog .note-pill>span[data-audience-public],.profile-note-dialog .note-pill>span[data-audience-friends]{display:inline-flex;align-items:center;justify-content:center;flex:none;line-height:0;margin:0;padding:0}
            .profile-note-dialog .note-pill>span[data-audience-public] svg,.profile-note-dialog .note-pill>span[data-audience-friends] svg,.profile-note-dialog .note-pill>svg{display:block;margin:0;vertical-align:middle}
            .profile-note-dialog .note-pill>span[data-audience-label]{display:block;line-height:20px;margin:0}
            .profile-note-dialog .note-save{background:var(--accent,#0860dd);color:#fff;padding:0 20px}
            .profile-note-dialog .note-duration{display:inline-flex;align-items:center;gap:4px;background:transparent;border:0;padding:0;font-size:13px}
            .profile-note-dialog .note-duration svg{width:13px;height:13px}
            .profile-note-dialog .note-control{position:relative;display:inline-flex}
            .profile-note-dialog .note-menu{position:absolute;z-index:2;bottom:calc(100% + 8px);left:0;min-width:155px;padding:6px;box-sizing:border-box;border:1px solid var(--line,#ddd);border-radius:14px;background:var(--card,#fff);color:var(--ink,#111);box-shadow:0 6px 24px #0002;text-align:left}
            .profile-note-dialog .note-duration-menu{top:calc(100% + 8px);bottom:auto}
            .profile-note-dialog .note-audience-menu{left:auto;right:0}
            .profile-note-dialog .note-menu button:not(.note-swatch):not(.note-emoji){display:flex;align-items:center;gap:8px;width:100%;padding:9px;border:0;border-radius:8px;background:transparent;text-align:left;font-size:13px}
            .profile-note-dialog .note-menu button[aria-pressed="true"]{color:var(--accent,#0860dd)}
            .profile-note-dialog .note-menu button svg{width:16px;height:16px}
            .profile-note-dialog .note-grid{display:grid;grid-template-columns:repeat(3,34px);gap:7px;padding:5px}
            .profile-note-dialog .note-swatch{width:34px;height:34px;display:grid;place-items:center;border:1px solid #8885;border-radius:50%;background:var(--note-bg);color:var(--note-ink);padding:0}
            .profile-note-dialog .note-swatch[aria-pressed="true"]{outline:2px solid var(--accent);outline-offset:2px;color:var(--note-ink)}
            .profile-note-dialog #note-palette-menu{width:190px;min-width:0;max-width:calc(100vw - 52px);padding:12px;border-radius:17px}
            .profile-note-dialog #note-palette-menu .note-grid{grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;padding:2px;justify-items:center}
            .profile-note-dialog #note-palette-menu .note-swatch{width:32px;height:32px;box-sizing:border-box;transition:transform .15s}
            .profile-note-dialog #note-palette-menu .note-swatch:hover{transform:scale(1.07)}
            .profile-note-dialog .note-palette-title{font-size:13px;font-weight:600;margin:0 0 10px}
            .profile-note-dialog .note-custom-color{display:flex;align-items:center;gap:8px;margin-top:12px;padding-top:10px;border-top:1px solid var(--line,#ddd)}
            .profile-note-dialog .note-custom-color input[type=color]{appearance:none;-webkit-appearance:none;width:32px;height:32px;flex:none;border:0;border-radius:50%;padding:0;background:transparent;cursor:pointer;overflow:hidden}
            .profile-note-dialog .note-custom-color input[type=color]::-webkit-color-swatch-wrapper{padding:0}
            .profile-note-dialog .note-custom-color input[type=color]::-webkit-color-swatch{border:1px solid #8885;border-radius:50%}
            .profile-note-dialog .note-custom-color input[type=color]::-moz-color-swatch{border:1px solid #8885;border-radius:50%}
            .profile-note-dialog .note-custom-color label{font-size:13px;cursor:pointer;flex:1}
            .profile-note-dialog .note-custom-color output{display:block;font-size:10px;color:var(--muted,#777);text-transform:uppercase}
            .profile-note-dialog .note-emoji-picker{position:absolute;z-index:3;left:0;bottom:calc(100% + 10px);top:auto;display:flex;flex-direction:column;width:min(272px,calc(100vw - 68px));height:224px;max-height:min(224px,42dvh);box-sizing:border-box;background:var(--card,#fff);color:var(--ink,#111);border:1px solid var(--line,#e5e5e5);border-radius:13px;box-shadow:var(--pop-golge,0 6px 24px #0002);overflow:hidden;transform-origin:bottom left}
            .profile-note-dialog .note-emoji-picker .ts-bas{display:flex;align-items:center;height:38px;padding:0 8px;box-sizing:border-box;flex:none}
            .profile-note-dialog .note-emoji-picker .ts-kay{display:flex;gap:5px;width:100%;padding:0;overflow-x:auto;scrollbar-width:none}
            .profile-note-dialog .note-emoji-picker .ts-sekme{display:grid;place-items:center;flex:0 0 26px;width:26px;height:26px;border:0;border-radius:8px;padding:0;margin:0;background:transparent;color:var(--muted);cursor:pointer}
            .profile-note-dialog .note-emoji-picker .ts-sekme.aktif{background:var(--cip-ust,var(--chip));color:var(--ink)}
            .profile-note-dialog .note-emoji-picker .ts-sekme svg{width:20px;height:20px}
            .profile-note-dialog .note-emoji-picker .ts-liste{flex:1;min-height:0;overflow-y:auto;overflow-x:hidden;padding:0 5px 5px 7px;scrollbar-width:thin;overscroll-behavior:contain}
            .profile-note-dialog .note-emoji-picker .ts-baslik{height:auto;padding:4px 0 3px;margin:0;font-size:12px;line-height:16px;color:var(--muted)}
            .profile-note-dialog .note-emoji-picker .ts-izgara{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:2px}
            .profile-note-dialog .note-emoji-picker .note-emoji{display:grid;place-items:center;width:100%;min-width:0;height:30px;padding:0;margin:0;border:0;border-radius:12px;background:transparent;cursor:pointer}
            .profile-note-dialog .note-emoji-picker .ts-izgara .emo{width:25px;max-width:100%;height:25px;font-size:22px;line-height:25px}
            @media(hover:hover){.profile-note-dialog .note-emoji-picker .note-emoji:hover,.profile-note-dialog .note-emoji-picker .ts-sekme:hover{background:var(--chip,#eee)}}
            @media(max-width:380px){.profile-note-dialog .note-emoji-picker .ts-izgara{gap:1px}.profile-note-dialog .note-emoji-picker .ts-izgara .emo{font-size:20px}.profile-note-dialog .note-emoji-picker .note-emoji{height:28px}}
            .profile-note-dialog:has(.note-emoji-picker:not([hidden])){overflow:visible}
            @media(max-height:480px){.profile-note-dialog:has(.note-emoji-picker:not([hidden])){overflow:auto}.profile-note-dialog .note-emoji-picker{height:160px;max-height:160px}}
            .profile-note-dialog:has(.note-duration-menu.is-custom:not([hidden])){overflow:visible}
            .profile-note-dialog #note-duration-menu.is-custom{display:block;width:176px;min-width:0;height:auto;min-height:0;max-width:calc(100vw - 40px);padding:9px;box-sizing:border-box;border-radius:13px;z-index:20;box-shadow:0 6px 24px #0002}
            .profile-note-dialog #note-duration-menu.is-custom>button{display:none}
            .profile-note-dialog #note-duration-menu .note-custom:not([hidden]){display:flex;flex-direction:column;gap:0;padding:0;margin:0;font-size:12px;line-height:normal;box-sizing:border-box;height:auto;min-height:0}
            .profile-note-dialog .note-custom-title{font-size:13px;line-height:16px;font-weight:600;margin:0 0 3px}
            .profile-note-dialog .note-custom label{display:block;color:var(--muted,#777);font-size:11px;line-height:14px;margin:0}
            .profile-note-dialog .note-custom-value{display:block;text-align:center;font-size:23px;font-weight:600;line-height:27px;margin:4px 0 5px}
            .profile-note-dialog .note-custom input[type=range]{appearance:none;-webkit-appearance:none;display:block;width:100%;height:20px;min-height:20px;box-sizing:border-box;margin:0;padding:2px;border:0;border-radius:999px;background:var(--chip,#f1f1f1);cursor:pointer;accent-color:var(--accent)}
            .profile-note-dialog .note-custom input[type=range]::-webkit-slider-thumb{appearance:none;-webkit-appearance:none;width:16px;height:16px;border:0;border-radius:50%;background:var(--card,#fff);box-shadow:0 1px 5px #0004}
            .profile-note-dialog .note-custom input[type=range]::-moz-range-thumb{width:16px;height:16px;border:0;border-radius:50%;background:var(--card,#fff);box-shadow:0 1px 5px #0004}
            .profile-note-dialog .note-custom input[type=range]:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
            .profile-note-dialog .note-custom-scale{display:flex;justify-content:space-between;align-items:center;margin:0;padding:3px 2px 6px;font-size:10px;line-height:12px;color:var(--ink)}
            .profile-note-dialog #note-duration-menu .note-custom button[data-note-custom-apply]{display:flex!important;visibility:visible!important;opacity:1!important;position:static;flex:none;justify-content:center;align-items:center;width:100%;height:30px;min-height:30px;box-sizing:border-box;margin:0;padding:0 10px;border:0;border-radius:999px;background:var(--accent,#0860dd)!important;color:#fff!important;font-size:12px;line-height:16px;font-weight:600;cursor:pointer;transition:filter .15s,transform .15s}
            .profile-note-dialog #note-duration-menu .note-custom button[data-note-custom-apply]:hover{filter:brightness(.9)}
            @media(max-width:480px){.profile-note-dialog .note-duration-menu.is-custom{left:auto;right:-20px}}
            @media(max-height:480px){.profile-note-dialog:has(.note-duration-menu.is-custom:not([hidden])){overflow:auto}.profile-note-dialog .note-duration-menu.is-custom{max-height:calc(100dvh - 100px);overflow:auto}}
            @media(hover:hover){.profile-note-dialog .note-icon:hover,.profile-note-dialog .note-pill:hover{background:#8883}.profile-note-dialog .note-save:hover{background:var(--accent,#0860dd);filter:brightness(.92)}.profile-note-dialog .note-menu button:not(.note-swatch):hover{background:var(--chip,#eee)}}
            html:has(.profile-note-dialog[open]),html:has(.profile-note-dialog[open]) body{overflow:hidden!important;overscroll-behavior:none}
            @media(max-width:480px){
                .profile-note-dialog{padding:16px;border-radius:24px}
                .profile-note-dialog .note-head{gap:9px;margin-bottom:18px}
                .profile-note-dialog .note-name{font-size:15px}
                .profile-note-dialog .note-sub,.profile-note-dialog .note-duration{font-size:12px}
                .profile-note-dialog textarea{min-height:100px;font-size:16px}
                .profile-note-dialog .note-info{margin:6px 0 12px}
                .profile-note-dialog .note-actions{display:flex;flex-wrap:nowrap;align-items:center;gap:4px;min-width:0}
                .profile-note-dialog .note-actions>.note-control,.profile-note-dialog .note-actions>.note-icon,.profile-note-dialog .note-actions>.note-save{flex:0 0 auto}
                .profile-note-dialog .note-spacer{flex:1 1 0;min-width:0}
                .profile-note-dialog .note-actions .note-icon{width:30px;height:36px;min-width:30px}
                .profile-note-dialog .note-actions .note-icon svg{width:18px;height:18px}
                .profile-note-dialog .note-pill{min-height:36px;gap:4px;padding:0 8px;font-size:12px}
                .profile-note-dialog .note-pill svg{width:15px;height:15px}
                .profile-note-dialog .note-save{padding:0 12px}
                .profile-note-dialog [data-note-menu-toggle="audience"]{max-width:100%;white-space:nowrap}
            }
            @media(max-width:400px){
                .profile-note-dialog [data-note-menu-toggle="audience"]>span[data-audience-label]{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap}
                .profile-note-dialog [data-note-menu-toggle="audience"]{padding:0 9px;gap:4px}
                .profile-note-dialog .note-actions .note-spacer{min-width:0}
            }
            @media(max-width:330px){
                .profile-note-dialog{padding:12px}
                .profile-note-dialog .note-actions{gap:2px}
                .profile-note-dialog .note-actions .note-icon{width:28px;min-width:28px}
                .profile-note-dialog .note-save{padding:0 9px}
            }
            @media(prefers-reduced-motion:reduce){.profile-note-dialog,.profile-note-dialog button{transition:none}.profile-note-dialog button:active{transform:none}}
        </style>
    @endif
    @if ($profileNotesReady && $r6Me)
        <dialog class="profile-note-dialog" id="profile-note-dialog" aria-label="Profil notu" data-note-color="{{ $noteColor }}" style="{{ $customNoteStyle($noteColor) }}">
            <form id="profile-note-form" method="POST" action="{{ route('profiles.note.update') }}">
                @csrf
                <input type="hidden" name="profile_note_color" value="{{ $noteColor }}">
                <input type="hidden" name="profile_note_audience" value="{{ $noteAudience }}">
                <input type="hidden" name="profile_note_days" value="{{ $noteDays }}">
                <div class="note-head">
                    <x-redesign.avatar :user="$user" :size="42" />
                    <div class="note-identity">
                        <div class="note-name">{{ $user->displayName() }}</div>
                        <div class="note-sub"><span>Profil notu</span>
                            <div class="note-control">
                                <button class="note-duration" type="button" data-note-menu-toggle="duration" aria-expanded="false" aria-controls="note-duration-menu"><x-redesign.icon name="clock" /><span data-duration-label>{{ $noteDays === 1 ? '24 saatlik' : $noteDays.' günlük' }}</span><x-redesign.icon name="chevron-down" /></button>
                                <div id="note-duration-menu" class="note-menu note-duration-menu" data-note-menu="duration" hidden>
                                    <button type="button" data-note-days="1">24 saat</button>
                                    <button type="button" data-note-days="2">2 gün</button>
                                    <button type="button" data-note-days="3">3 gün</button>
                                    <button type="button" data-note-custom>Özel süre</button>
                                    <div class="note-custom" data-note-custom-box hidden>
                                        <div class="note-custom-title">Özel süre</div>
                                        <label for="note-custom-days">En fazla 10 gün</label>
                                        <output class="note-custom-value" for="note-custom-days" data-note-custom-value>{{ $noteDays }} gün</output>
                                        <input id="note-custom-days" type="range" min="1" max="10" step="1" value="{{ $noteDays }}">
                                        <div class="note-custom-scale" aria-hidden="true"><span>1</span><span>5</span><span>10</span></div>
                                        <button type="button" data-note-custom-apply>Uygula</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button class="note-icon note-close" type="button" data-note-close aria-label="Kapat"><x-redesign.icon name="x" /></button>
                </div>
                <textarea id="profile-note-text" name="profile_note" maxlength="80" required aria-label="Profil notu" placeholder="Ne düşünüyorsun?">{{ old('profile_note', $editableProfileNote) }}</textarea>
                <div class="note-info"><span id="profile-note-count">0/80</span></div>

                @error('profile_note')<p role="alert">{{ $message }}</p>@enderror
                @error('profile_note_days')<p role="alert">{{ $message }}</p>@enderror
                @error('profile_note_color')<p role="alert">{{ $message }}</p>@enderror
                @error('profile_note_audience')<p role="alert">{{ $message }}</p>@enderror
                <div class="note-actions">
                    <div class="note-control">
                        <button class="note-icon" type="button" data-note-menu-toggle="emoji" aria-label="Emoji ekle" aria-expanded="false" aria-controls="note-emoji-menu"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 14a4 4 0 0 0 8 0M9 9h.01M15 9h.01"/></svg></button>
                        <div id="note-emoji-menu" class="tepki-sec yazici-sec note-emoji-picker" data-note-menu="emoji" role="group" aria-label="Emoji seç" hidden>
                            <div class="ts-bas"><div class="ts-kay">
                                @foreach ($noteEmojiGroups as $i => $group)
                                    <button type="button" @class(['ts-sekme', 'aktif' => $i === 0]) data-note-emoji-tab="{{ $i }}" title="{{ $group['name'] }}" aria-label="{{ $group['name'] }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}">@if ($i === 0)<x-redesign.icon name="clock" />@else<i class="emo">{{ $group['items'][0] }}</i>@endif</button>
                                @endforeach
                            </div></div>
                            <div class="ts-liste" data-note-emoji-list>
                                @foreach ($noteEmojiGroups as $i => $group)
                                    <div class="ts-grup" data-note-emoji-group="{{ $i }}"><div class="ts-baslik">{{ $group['name'] }}</div><div class="ts-izgara">
                                        @foreach ($group['items'] as $emoji)
                                            <button type="button" class="note-emoji" data-note-emoji="{{ $emoji }}" aria-label="{{ $emoji }}"><i class="emo">{{ $emoji }}</i></button>
                                        @endforeach
                                    </div></div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="note-control">
                        <button class="note-icon" type="button" data-note-menu-toggle="palette" aria-label="Not rengi" aria-expanded="false" aria-controls="note-palette-menu"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 0 18h1.5a2 2 0 0 0 1.4-3.4 1.5 1.5 0 0 1 1.1-2.6H18a3 3 0 0 0 3-3 9 9 0 0 0-9-9Z"/><circle cx="7.5" cy="11" r=".8"/><circle cx="10" cy="7" r=".8"/><circle cx="15" cy="7.5" r=".8"/></svg></button>
                        <div id="note-palette-menu" class="note-menu" data-note-menu="palette" hidden><div class="note-palette-title">Not rengi</div><div class="note-grid">
                            @foreach ($noteColors as $key => $label)
                                <button type="button" class="note-swatch" data-note-color="{{ $key }}" data-note-pick-color="{{ $key }}" aria-label="{{ $label }}" title="{{ $label }}" aria-pressed="{{ $noteColor === $key ? 'true' : 'false' }}"><span data-swatch-check @if ($noteColor !== $key) hidden @endif>✓</span></button>
                            @endforeach
                        </div>
                        <div class="note-custom-color">
                            <input type="color" id="note-custom-color" value="{{ str_starts_with($noteColor, '#') ? $noteColor : '#f9df83' }}" aria-label="Özel renk seç">
                            <label for="note-custom-color">Özel renk<output data-note-hex>{{ str_starts_with($noteColor, '#') ? $noteColor : '#f9df83' }}</output></label>
                        </div>
                        </div>
                    </div>
                    <span class="note-spacer"></span>
                    @if ($editableProfileNote)<button type="submit" class="note-icon note-delete" form="profile-note-delete" aria-label="Notu sil" title="Notu sil"><x-redesign.icon name="trash-2" /></button>@endif
                    <div class="note-control">
                        <button class="note-pill" type="button" data-note-menu-toggle="audience" aria-expanded="false" aria-controls="note-audience-menu"><span data-audience-public @if ($noteAudience === 'friends') hidden @endif><x-redesign.icon name="globe" /></span><span data-audience-friends @if ($noteAudience !== 'friends') hidden @endif><x-redesign.icon name="users" /></span><span data-audience-label>{{ $noteAudience === 'friends' ? 'Arkadaşlar' : 'Herkese açık' }}</span><x-redesign.icon name="chevron-down" /></button>
                        <div id="note-audience-menu" class="note-menu note-audience-menu" data-note-menu="audience" hidden>
                            <button type="button" data-note-audience="public"><x-redesign.icon name="globe" />Herkese açık</button>
                            <button type="button" data-note-audience="friends"><x-redesign.icon name="users" />Arkadaşlar</button>
                        </div>
                    </div>
                    <button class="note-pill note-save" type="submit">Paylaş</button>
                </div>
            </form>
            @if ($editableProfileNote)
                <form id="profile-note-delete" method="POST" action="{{ route('profiles.note.delete') }}">@csrf @method('DELETE')</form>
            @endif
        </dialog>
        <script>
            (() => {
                const dialog = document.getElementById('profile-note-dialog');
                if (!dialog) return;
                const form = document.getElementById('profile-note-form');
                const field = document.getElementById('profile-note-text');
                const count = document.getElementById('profile-note-count');
                const color = form.elements.namedItem('profile_note_color');
                const audience = form.elements.namedItem('profile_note_audience');
                const days = form.elements.namedItem('profile_note_days');
                const custom = dialog.querySelector('[data-note-custom-box]');
                const customDays = document.getElementById('note-custom-days');
                const durationMenu = document.getElementById('note-duration-menu');
                const customValue = dialog.querySelector('[data-note-custom-value]');
                const updateCustomValue = () => {
                    customValue.textContent = customDays.value + ' gün';
                    customDays.setAttribute('aria-valuetext', customDays.value + ' gün');
                };
                customDays.addEventListener('input', updateCustomValue);
                const update = () => { count.textContent = field.value.length + '/80'; };
                const emojiList = dialog.querySelector('[data-note-emoji-list]');
                const emojiTabs = [...dialog.querySelectorAll('[data-note-emoji-tab]')];
                const emojiGroups = [...dialog.querySelectorAll('[data-note-emoji-group]')];
                const markEmojiTab = index => emojiTabs.forEach((tab,i) => {
                    tab.classList.toggle('aktif',i===index);
                    tab.setAttribute('aria-pressed',String(i===index));
                });
                emojiList.addEventListener('scroll', () => {
                    const top = emojiList.getBoundingClientRect().top;
                    let active = 0;
                    emojiGroups.forEach((group,i) => {if(group.getBoundingClientRect().top <= top+18) active=i;});
                    markEmojiTab(active);
                }, {passive:true});
                const closeMenus = () => {
                    dialog.querySelectorAll('[data-note-menu]').forEach(m => m.hidden = true);
                    dialog.querySelectorAll('[data-note-menu-toggle]').forEach(t => t.setAttribute('aria-expanded','false'));
                    custom.hidden = true;
                    durationMenu.classList.remove('is-custom');
                };
                const setDays = value => {
                    const n = Math.max(1, Math.min(10, Math.round(Number(value) || 1)));
                    days.value = String(n);
                    dialog.querySelector('[data-duration-label]').textContent = n === 1 ? '24 saatlik' : n + ' günlük';
                    dialog.querySelectorAll('[data-note-days]').forEach(b => b.setAttribute('aria-pressed',String(Number(b.dataset.noteDays) === n)));
                };
                const setAudience = value => {
                    audience.value = value === 'friends' ? 'friends' : 'public';
                    const friends = audience.value === 'friends';
                    dialog.querySelector('[data-audience-label]').textContent = friends ? 'Arkadaşlar' : 'Herkese açık';
                    dialog.querySelector('[data-audience-public]').hidden = friends;
                    dialog.querySelector('[data-audience-friends]').hidden = !friends;
                    dialog.querySelectorAll('[data-note-audience]').forEach(b => b.setAttribute('aria-pressed',String(b.dataset.noteAudience === audience.value)));
                };
                const customColor = document.getElementById('note-custom-color');
                const hexLabel = dialog.querySelector('[data-note-hex]');
                const setColor = value => {
                    color.value = value;
                    dialog.dataset.noteColor = value;
                    dialog.style.removeProperty('--note-bg');
                    dialog.style.removeProperty('--note-ink');
                    if (/^#[0-9a-f]{6}$/i.test(value)) {
                        const rgb = value.slice(1).match(/../g).map(x => parseInt(x,16)/255).map(x => x <= .04045 ? x/12.92 : ((x+.055)/1.055)**2.4);
                        const light = .2126*rgb[0]+.7152*rgb[1]+.0722*rgb[2];
                        dialog.style.setProperty('--note-bg',value);
                        dialog.style.setProperty('--note-ink',light > .179 ? '#111111' : '#ffffff');
                        customColor.value = value;
                        hexLabel.textContent = value;
                    }
                    dialog.querySelectorAll('[data-note-pick-color]').forEach(b => {
                        const selected = b.dataset.notePickColor === value;
                        b.setAttribute('aria-pressed',String(selected));
                        b.querySelector('[data-swatch-check]').hidden = !selected;
                    });
                };
                customColor.addEventListener('input', () => setColor(customColor.value));
                customColor.addEventListener('change', () => setColor(customColor.value));
                update();setDays(days.value);setAudience(audience.value);setColor(color.value);
                field.addEventListener('input',update);
                dialog.addEventListener('close',closeMenus);
                document.addEventListener('click',event => {
                    if (event.target.closest('[data-note-open]') && !dialog.open) dialog.showModal();
                    if (event.target.closest('[data-note-close]') || event.target === dialog) {dialog.close();return;}
                    if (!dialog.contains(event.target)) return;
                    const toggle = event.target.closest('[data-note-menu-toggle]');
                    if (toggle) {
                        const menu = document.getElementById(toggle.getAttribute('aria-controls'));
                        const wasOpen = !menu.hidden;
                        closeMenus();
                        if (!wasOpen) {menu.hidden = false;toggle.setAttribute('aria-expanded','true');}
                        return;
                    }
                    const emojiTab = event.target.closest('[data-note-emoji-tab]');
                    if (emojiTab) {
                        const i = Number(emojiTab.dataset.noteEmojiTab);
                        const group = emojiGroups[i];
                        if (group) {
                            emojiList.scrollTop += group.getBoundingClientRect().top - emojiList.getBoundingClientRect().top;
                            markEmojiTab(i);
                        }
                        return;
                    }
                    const emoji = event.target.closest('[data-note-emoji]');
                    const swatch = event.target.closest('[data-note-pick-color]');
                    const choice = event.target.closest('[data-note-audience]');
                    const preset = event.target.closest('[data-note-days]');
                    if (emoji) {
                        const start = field.selectionStart, end = field.selectionEnd;
                        const value = emoji.dataset.noteEmoji;
                        if (field.value.length - (end-start) + value.length <= 80) field.setRangeText(value,start,end,'end');
                        update();closeMenus();field.focus();return;
                    }
                    if (swatch) {setColor(swatch.dataset.notePickColor);closeMenus();return;}
                    if (choice) {setAudience(choice.dataset.noteAudience);closeMenus();return;}
                    if (preset) {setDays(preset.dataset.noteDays);closeMenus();return;}
                    if (event.target.closest('[data-note-custom]')) {
                        custom.hidden = false;
                        durationMenu.classList.add('is-custom');
                        customDays.value = Number(days.value) > 3 ? days.value : '4';
                        updateCustomValue();
                        customDays.focus({preventScroll:true});
                        return;
                    }
                    if (event.target.closest('[data-note-custom-apply]')) {setDays(customDays.value);closeMenus();return;}
                    if (!event.target.closest('[data-note-menu]')) closeMenus();
                });
                @if ($errors->hasAny(['profile_note','profile_note_days','profile_note_color','profile_note_audience']))
                    dialog.showModal();
                @endif
            })();
        </script>
    @endif
    @if ($hasMaskedNote)
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
                document.querySelectorAll('[data-note-censor-canvas]').forEach(c => {
                    const ctx = c.getContext('2d');
                    if (!ctx) return;
                    const speed = 1.2;
                    const width = c.width, height = c.height;
                    const count = Math.max(30, Math.min(366, Math.round(width * height / 11)));
                    const pts = Array.from({length:count}, () => ({
                        x: 3+Math.random()*(width-6), y: 3+Math.random()*(height-6),
                        r: .7+Math.random()*.83, alpha:.65+Math.random()*.35, ph:Math.random()*Math.PI*2
                    }));
                    let t=0, raf=0, last=0, visible=true;
                    function frame(now=0) {
                        raf=0;
                        if (!c.isConnected || document.hidden || !visible) return;
                        if (!last || now-last>=32 || reduce.matches) {
                            last=now;
                            ctx.clearRect(0,0,width,height);
                            ctx.fillStyle=getComputedStyle(c).color;
                            if (!reduce.matches) t+=.08*speed;
                            for (const p of pts) {
                                const jx=reduce.matches?0:Math.sin(t+p.ph)*1.75*speed+(Math.random()-.5)*2*speed;
                                const jy=reduce.matches?0:Math.cos(t*1.2+p.ph)*1.75*speed+(Math.random()-.5)*2*speed;
                                ctx.globalAlpha=p.alpha;
                                ctx.beginPath();ctx.arc(p.x+jx,p.y+jy,p.r,0,Math.PI*2);ctx.fill();
                            }
                            ctx.globalAlpha=1;
                        }
                        if (!reduce.matches) raf=requestAnimationFrame(frame);
                    }
                    function restart() {
                        if(raf) cancelAnimationFrame(raf);
                        raf=0;last=0;
                        if (!document.hidden && visible) frame();
                    }
                    if ('IntersectionObserver' in window) new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;restart();}).observe(c);
                    document.addEventListener('visibilitychange',restart);
                    reduce.addEventListener?.('change',restart);
                    restart();
                });
            }, {once:true});
        </script>
    @endif
    @auth
        <script>
            document.addEventListener('click', event => {
                const control = event.target.closest?.('[data-note-hide]');
                if (!control) return;
                event.preventDefault();
                const bubble = control.closest('.profile-thought');
                if (bubble) bubble.hidden = true;
            });
        </script>
    @endauth
    <section class="kart profil">
        {{-- Kapak fotoğrafı: Ayarlar > Blog ayarları (users.cover_path); yoksa düz bant --}}
        <div @class(['kapak', 'resimli' => $user->coverUrl()]) @if ($user->coverUrl()) style="background-image:url('{{ $user->coverUrl() }}')" @endif>
            @if ($r6Me)
                <form class="r6-cover-upload" method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="full_name" value="{{ $user->full_name ?: $user->displayName() }}">
                    <label class="r6-cover-edit"><x-redesign.icon name="image-plus" />{{ $user->coverUrl() ? 'Kapağı değiştir' : 'Kapak ekle' }}<input type="file" name="cover" accept="image/jpeg,image/png,image/webp" aria-label="Kapak fotoğrafı seç" onchange="if(this.files.length)this.form.requestSubmit()"></label>
                </form>
            @endif
        </div>
        <div class="ust3">
            <span @class(['buyuk-k', 'cevrimici' => $user->isOnline()])><x-redesign.avatar :user="$user" :size="90" class="buyuk" />
                @if ($profileNotesReady && $r6Me)
                    <span class="profile-thought has-note-hide" data-note-color="{{ $savedNoteColor }}" style="{{ $customNoteStyle($savedNoteColor) }}">
                        <button type="button" class="profile-thought-edit" data-note-open aria-label="{{ $activeProfileNote ? 'Profil notunu düzenle' : 'Profil notu ekle' }}">
                            @if (filled($activeProfileNote))
                                {!! $noteBubbleHtml !!}<span class="profile-thought-prompt"> Düzenle</span>
                            @else
                                <span class="profile-thought-placeholder">Not bırak…</span>
                            @endif
                        </button>
                        <button type="button" class="profile-thought-hide" data-note-hide aria-label="Notu geçici olarak gizle" title="Notu gizle"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button>
                    </span>
                @elseif ($activeProfileNote)
                    <span @class(['profile-thought', 'has-note-hide' => auth()->check()]) data-note-color="{{ $savedNoteColor }}" style="{{ $customNoteStyle($savedNoteColor) }}">{!! $noteBubbleHtml !!}
                        @auth
                            <button type="button" class="profile-thought-hide" data-note-hide aria-label="Notu geçici olarak gizle" title="Notu gizle"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button>
                        @endauth
                    </span>
                @endif
                @if ($r6Me)
                    <form class="r6-avatar-upload" method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="full_name" value="{{ $user->full_name ?: $user->displayName() }}">
                        <button type="button" class="r6-avatar-edit" data-avatar-menu-toggle aria-label="Profil fotoğrafı seçenekleri" aria-expanded="false" aria-controls="r6AvatarOptions"><x-redesign.icon name="image-plus" /></button>
                        <input type="file" name="avatar" accept="image/jpeg,image/png" data-avatar-still hidden aria-label="Profil fotoğrafı seç">
                        @if ($user->isPro())
                            <input type="file" name="avatar" accept="image/gif,video/mp4,video/quicktime,video/webm" data-avatar-motion hidden disabled aria-label="GIF veya video seç">
                        @endif
                        <div id="r6AvatarOptions" class="r6-avatar-options" hidden>
                            <button type="button" data-avatar-view><x-redesign.icon name="image" /><span>Görüntüle</span></button>
                            <button type="button" data-avatar-pick="still"><x-redesign.icon name="pencil" /><span>Değiştir</span></button>
                            <button type="button" @if ($user->isPro()) data-avatar-pick="motion" @else data-ad-pro-open @endif><img class="r6-avatar-motion-icon" src="https://media.baamboozle.com/uploads/images/253430/1639164636_244468_gif-url.gif" alt="" width="24" height="24" referrerpolicy="no-referrer"><span>Video avatar</span><b>PRO</b></button>
                        </div>
                    </form>
                @endif
            </span>
            <div class="dug">
                @auth
                    @if (! $r6Me && ! $isBlocked)
                        @php
                            $profileMutedAuthors = array_map('intval', (array) data_get(auth()->user()->notification_preferences, 'muted_authors', []));
                            $profileNotify = $isFollowing && ! in_array((int) $user->id, $profileMutedAuthors, true);
                        @endphp
                        <style>
                            .profil .profile-subscription{display:flex;align-items:center;flex:none}
                            .profil .profile-subscription form[data-r6-durum="1"]{display:none}
                            .profil .profile-subscription form[data-r6-durum="0"]~.profile-sub-bell{display:none}
                            .profil .profile-sub-bell[aria-pressed="true"]{color:var(--accent)}
                            .profil .profile-sub-bell[aria-pressed="true"].is-ringing .profile-bell-on{transform-origin:50% 18%;animation:profile-bell-ring .65s ease-in-out both}
                            @keyframes profile-bell-ring{
                                0%,100%{transform:rotate(0)}
                                15%{transform:rotate(24deg)}
                                32%{transform:rotate(-22deg)}
                                49%{transform:rotate(16deg)}
                                66%{transform:rotate(-11deg)}
                                83%{transform:rotate(5deg)}
                            }
                            @media(prefers-reduced-motion:reduce){.profil .profile-sub-bell[aria-pressed="true"].is-ringing .profile-bell-on{animation:none}}
                            .profil .profile-sub-bell[aria-pressed="true"] .profile-bell-off,
                            .profil .profile-sub-bell[aria-pressed="false"] .profile-bell-on{display:none}
                            .profil:not(:has(.profile-subscription form[data-r6-durum="1"])) .profile-unsubscribe{display:none}
                        </style>
                        <div class="profile-subscription" data-card-subscription>
                        <form id="profile-follow-form" action="{{ route('users.follow', $user) }}" method="POST" data-r6-gecis data-r6-alan="following" data-r6-durum="{{ $isFollowing ? '1' : '0' }}" data-r6-acik="Abonesin" data-r6-kapali="Abone ol">
                            @csrf
                            <button type="submit" @class(['mavi', 'abone', 'oldu' => $isFollowing]) aria-pressed="{{ $isFollowing ? 'true' : 'false' }}"><x-redesign.icon name="plus" class="kapali-i" /><x-redesign.icon name="check" class="acik-i" /><span class="yazi-t">{{ $isFollowing ? 'Abonesin' : 'Abone ol' }}</span></button>
                        </form>
                        <button type="submit" form="profile-notification-form" class="yuv profile-sub-bell" data-card-sub-bell aria-pressed="{{ $profileNotify ? 'true' : 'false' }}" aria-label="{{ $profileNotify ? 'Bildirimleri kapat' : 'Bildirimleri aç' }}">
                            <x-redesign.icon name="bell" class="profile-bell-on" /><x-redesign.icon name="bell-off" class="profile-bell-off" />
                        </button>
                        </div>
                        <form id="profile-notification-form" method="POST" action="{{ route('users.follow', $user) }}" hidden style="display:none">
                            @csrf
                            <input type="hidden" name="notifications" value="{{ $profileNotify ? '0' : '1' }}">
                        </form>
                        <script>
                        (() => {
                            const form = document.getElementById('profile-notification-form');
                            const follow = document.getElementById('profile-follow-form');
                            const bell = document.querySelector('.profile-sub-bell');
                            if (!form || !follow || !bell) return;
                            const input = form.elements.namedItem('notifications');
                            const updateInput = () => { input.value = bell.getAttribute('aria-pressed') === 'true' ? '0' : '1'; };
                            new MutationObserver(updateInput).observe(bell, {attributes:true,attributeFilter:['aria-pressed']});
                            bell.addEventListener('click', event => {
                                event.preventDefault();
                                event.stopPropagation();
                                if (!bell.disabled) { updateInput(); form.requestSubmit(); }
                            });
                            form.addEventListener('submit', async event => {
                                event.preventDefault();
                                if (bell.disabled || follow.dataset.r6Durum !== '1' || follow.dataset.r6Mesgul) return;
                                updateInput();
                                const enabled = input.value === '1';
                                bell.disabled = true;
                                bell.setAttribute('aria-busy','true');
                                try {
                                    const response = await fetch(form.action, {
                                        method:'POST', credentials:'same-origin',
                                        headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
                                        body:new FormData(form)
                                    });
                                    if (!response.ok || response.redirected) throw new Error(String(response.status));
                                    const data = await response.json();
                                    if (typeof data.notifications !== 'boolean') throw new Error('Invalid response');
                                    document.querySelectorAll('[data-card-subscription]').forEach(group => {
                                        if (group.querySelector('form')?.action !== form.action) return;
                                        const peer = group.querySelector('[data-card-sub-bell]');
                                        if (!peer) return;
                                        peer.setAttribute('aria-pressed', String(data.notifications));
                                        peer.setAttribute('aria-label', data.notifications ? 'Bildirimleri kapat' : 'Bildirimleri aç');
                                    });
                                    bell.removeAttribute('title');
                                    bell.classList.remove('is-ringing');
                                    if (enabled && data.notifications) {
                                        void bell.getBoundingClientRect();
                                        bell.classList.add('is-ringing');
                                    }
                                    updateInput();
                                } catch (error) {
                                    console.error('Profile notification preference:', error);
                                    const message = error.message === '403' ? 'Bildirim tercihi için hesabınızı doğrulayın ve aboneliğinizi kontrol edin.' : error.message === '429' ? 'Çok fazla işlem yapıldı. Biraz sonra tekrar deneyin.' : 'Bildirim tercihi kaydedilemedi. Tekrar deneyin.';
                                    bell.setAttribute('title',message);
                                    window.alert(message);
                                } finally {
                                    bell.disabled = false;
                                    bell.removeAttribute('aria-busy');
                                }
                            });
                        })();
                        </script>
                        <form action="{{ route('messenger.start', $user) }}" method="POST">
                            @csrf
                            <button class="yuv" type="submit" aria-label="{{ $user->displayName() }} kullanıcısına mesaj gönder" title="Mesaj gönder"><x-redesign.icon name="message-circle" /></button>
                        </form>
                    @endif
                    <button type="button" class="yuv" data-profile-qr-open aria-label="Profil QR kodu" title="Profil QR kodu"><svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.4"/><rect x="14" y="3" width="7" height="7" rx="1.4"/><rect x="3" y="14" width="7" height="7" rx="1.4"/><path d="M14 14h3v3h4m-7 4h3m4 0v-1m0-6h-1"/></svg></button>
                    <span class="acilir sag-ac">
                        <button class="yuv" type="button" data-r6-ac="r6ProfilMenu" aria-expanded="false" aria-haspopup="menu" aria-label="Profil menüsü"><x-redesign.icon name="ellipsis" /></button>
                        <span class="menu-k" id="r6ProfilMenu" role="menu" hidden @unless ($r6Me) style="min-width:190px;border-radius:14px;padding:4px" @endunless>
                            @if ($r6Me)
                                <a href="{{ route('settings.edit') }}"><x-redesign.icon name="settings" />Ayarlar</a>
                                <a href="{{ route('posts.create') }}" data-post-composer-trigger><x-redesign.icon name="square-pen" />Yeni yazı</a>
                                <a href="{{ route('members.index') }}"><x-redesign.icon name="trophy" />Üye sıralaması</a>
                            @else
                                @unless ($isBlocked)
                                    <button type="submit" form="profile-follow-form" class="profile-unsubscribe"><x-redesign.icon name="user-minus" /><span>Abonelikten çık</span></button>
                                @endunless
                                <button type="button" data-profile-report-open><x-redesign.icon name="flag" /><span>Bildir</span></button>
                                @unless ($isBlocked)
                                    <form action="{{ route('users.block', $user) }}" method="POST">
                                        @csrf
                                        <button type="submit"><x-redesign.icon name="eye-off" /><span>Engellemek</span></button>
                                    </form>
                                @endunless
                            @endif
                        </span>
                    </span>
                @else
                    @unless ($isBlocked)
                        <a class="mavi abone" href="{{ route('login') }}"><x-redesign.icon name="plus" />Abone ol</a>
                    @endunless
                @endauth
            </div>
            <h1>{{ $user->displayName() }}<x-redesign.dogrulama :user="$user" :size="22" /> @if ($user->isPro())<span class="pro-r" title="Pro üye">PRO</span>@endif</h1>
            <div class="tut">
                    @if ($user->editorialRoleLabel())
                        <span title="Ografi tarafından atanan editoryal rol" style="display:inline-flex;align-items:center;padding:3px 8px;border:1px solid currentColor;border-radius:8px;font-size:12px;font-weight:600;">{{ $user->editorialRoleLabel() }}</span>
                    @endif
                @if ($r6ShowScore)<b>+{{ number_format($reputationScore, 0, ',', '.') }}</b>@endif
                @if ($publicUsername = $user->publicUsername())<span>{{ '@'.$publicUsername }}</span>@endif
                <span>{{ $r6Since }}</span>
                @if ($topPosition)<a href="{{ route('members.index') }}" class="cip-d mavi-c"><x-redesign.icon name="trophy" />Top {{ $topPosition }}</a>@endif
            </div>
            @if ($user->signature)
                <p class="bio">{{ $user->signature }}</p>
            @endif
            <div class="sayi">
                <span><b>{{ number_format($followersCount, 0, ',', '.') }}</b> abone</span>
                <span><b>{{ number_format($followingCount, 0, ',', '.') }}</b> abonelik</span>
                <span><b>{{ number_format($posts->total(), 0, ',', '.') }}</b> yazı</span>
            </div>
            @if ($earnedRewardBadges->isNotEmpty() || ! empty($reputationBadge['image']))
                @php
                    $r6BadgeItems = collect();
                    if (!empty($reputationBadge['image'])) $r6BadgeItems->push($reputationBadge);
                    $r6BadgeItems = $r6BadgeItems->concat($earnedRewardBadges)->unique(fn ($b) => ($b['name'] ?? '').'|'.($b['image'] ?? ''))->values();
                @endphp
                <div class="rozet" aria-label="Rozetler">
                    @foreach ($r6BadgeItems->take(4) as $item)
                        <button type="button" class="r6-badge-trigger" data-r6-badge-index="{{ $loop->index }}" aria-label="{{ $item['name'] ?? 'Rozet' }}" aria-haspopup="dialog">
                            @if (filled($item['image'] ?? null))
                                <img class="kav" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item['image']) }}" alt="{{ $item['name'] ?? 'Rozet' }}">
                            @else
                                <span class="kav yok"><x-redesign.icon name="trophy" /></span>
                            @endif
                        </button>
                    @endforeach
                    @if ($r6BadgeItems->count() > 4)<a class="hap r6-badge-trigger" data-r6-badge-count href="{{ route('collection.user', $user) }}" aria-label="Koleksiyon sayfasını aç">+{{ $r6BadgeItems->count() - 4 }}</a>@endif
                </div>
                @include('r6.rozet-3d', ['r6BadgeItems' => $r6BadgeItems])
            @endif
        </div>
    </section>

    <section class="kart psekme-k" data-r6-sekmeler>
        <div class="psekme" role="tablist">
            <a href="?sekme=yazilar" role="tab" data-r6-sekme="yazilar" @class(['aktif' => $r6Tab === 'yazilar']) aria-selected="{{ $r6Tab === 'yazilar' ? 'true' : 'false' }}">Yazılar</a>
            <a href="?sekme=yorumlar" role="tab" data-r6-sekme="yorumlar" @class(['aktif' => $r6Tab === 'yorumlar']) aria-selected="{{ $r6Tab === 'yorumlar' ? 'true' : 'false' }}">Yorumlar</a>
            <a href="?sekme=hakkinda" role="tab" data-r6-sekme="hakkinda" @class(['aktif' => $r6Tab === 'hakkinda']) aria-selected="{{ $r6Tab === 'hakkinda' ? 'true' : 'false' }}">Hakkında</a>
        </div>
    </section>

    <div data-r6-panel="yazilar" role="tabpanel" @if ($r6Tab !== 'yazilar') hidden @endif>
        @forelse ($posts as $post)
            @if ($post->advertisement && $post->advertisement->status === 'approved')
                @include('advertisements._card', ['ad' => $post->advertisement])
            @elseif (! $post->advertisement)
                @include('posts._card', ['post' => $post])
            @elseif ($r6Me)
                <article class="kart yazi sponsor" style="padding-bottom:20px">
                    <div class="s-ust2">
                        <x-redesign.avatar :user="$user" :size="40" class="kav" />
                        <div class="g"><b>{{ $user->displayName() }}</b><span>Sponsorlu içerik · Yayın onayı bekleniyor</span></div>
                        <a class="gri" href="{{ route('advertisements.edit', $post->advertisement) }}"><x-redesign.icon name="pencil" />Reklamı düzenle</a>
                    </div>
                    <h2 style="margin-top:16px">{{ $post->title }}</h2>
                    @if ($post->excerpt)<p class="ozet">{{ $post->excerpt }}</p>@endif
                </article>
            @endif
        @empty
            <section class="kart bos"><x-redesign.icon name="file-text" /><b>Henüz yazı yok</b><p>{{ $r6Me ? 'İlk yazını yazdığında burada görünecek.' : 'Yazdığında burada görünecek.' }}</p>@if ($r6Me)<a class="mavi" href="{{ route('posts.create') }}" data-post-composer-trigger>Yazı yaz</a>@endif</section>
        @endforelse
        @include('layouts._pagination', ['paginator' => $posts])
    </div>

    <div data-r6-panel="yorumlar" role="tabpanel" @if ($r6Tab !== 'yorumlar') hidden @endif>
        @if ($comments->isNotEmpty())
            <section class="kart">
                @foreach ($comments as $comment)
                    <div class="yrm">
                        <x-redesign.avatar :user="$user" :size="36" />
                        <div class="g">
                            <div class="ust-y"><b>{{ $user->displayName() }}</b><time datetime="{{ $comment->created_at->toAtomString() }}">{{ $comment->created_at->diffForHumans() }}</time></div>
                            @if ($comment->post)
                                <a class="hedef" href="{{ route('posts.show', $comment->post) }}#comment-{{ $comment->id }}"><x-redesign.icon name="file-text" /><span>{{ $comment->post->title }}</span></a>
                            @endif
                            <p>{{ $comment->body }}</p>
                        </div>
                    </div>
                @endforeach
            </section>
        @else
            <section class="kart bos"><x-redesign.icon name="message-circle" /><b>Henüz yorum yok</b><p>Yorumları burada görünecek.</p></section>
        @endif
        @include('layouts._pagination', ['paginator' => $comments])
    </div>

    <div data-r6-panel="hakkinda" role="tabpanel" @if ($r6Tab !== 'hakkinda') hidden @endif>
        <section class="kart hakkinda-k">
            <h3>Hakkında</h3>
            @if ($user->bio)<p class="bio-u">{{ $user->bio }}</p>@endif
            @if ($user->website)
                <a class="hk" href="{{ $user->website }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="link" />{{ parse_url($user->website, PHP_URL_HOST) ?: $user->website }}</a>
            @endif
            @if ($user->instagram)<a class="hk" href="https://instagram.com/{{ rawurlencode(ltrim($user->instagram, '@')) }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="instagram" />{{ '@'.ltrim($user->instagram, '@') }}</a>@endif
            @if ($user->telegram)<a class="hk" href="https://t.me/{{ rawurlencode(ltrim($user->telegram, '@')) }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="send" />{{ '@'.ltrim($user->telegram, '@') }}</a>@endif
            @if ($user->threads)<a class="hk" href="https://threads.net/@{{ rawurlencode(ltrim($user->threads, '@')) }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="at-sign" />{{ '@'.ltrim($user->threads, '@') }}</a>@endif
            @if ($user->youtube)<a class="hk" href="https://youtube.com/@{{ rawurlencode(ltrim($user->youtube, '@')) }}" target="_blank" rel="noopener noreferrer"><x-redesign.icon name="youtube" />{{ '@'.ltrim($user->youtube, '@') }}</a>@endif
            <div class="hk"><x-redesign.icon name="calendar" />{{ $r6Since }}</div>
            @if (! $user->bio && ! $user->website && ! $user->instagram && ! $user->telegram && ! $user->threads && ! $user->youtube)
                <p class="bio-u" style="color:var(--muted)">{{ $r6Me ? 'Ayarlardan kendini tanıtan birkaç cümle ekleyebilirsin.' : 'Henüz bir şey yazmamış.' }}</p>
            @endif
        </section>
        <section class="kart hakkinda-k">
            <h3>{{ number_format($followersCount, 0, ',', '.') }} abone</h3>
            @forelse ($allProfileFollowers as $follower)
                <a class="kanal-s" href="{{ route('profiles.show', $follower) }}">
                    <x-redesign.avatar :user="$follower" :size="40" class="kav" />
                    <div><b>{{ $follower->displayName() }}</b><span>{{ number_format($follower->posts_count ?? 0, 0, ',', '.') }} yazı</span></div>
                </a>
            @empty
                <p class="bio-u" style="color:var(--muted)">Henüz abone yok.</p>
            @endforelse
            @if ($followersCount > $allProfileFollowers->count())<p class="bio-u" style="color:var(--muted)">İlk 100 abone gösteriliyor.</p>@endif
        </section>
    </div>
@endsection
