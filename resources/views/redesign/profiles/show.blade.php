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
        $profileNotesReady = \Illuminate\Support\Facades\Schema::hasColumn('users', 'profile_note');
        $activeProfileNote = $profileNotesReady && $user->profile_note_expires_at && $user->profile_note_expires_at->isFuture() ? $user->profile_note : null;
    @endphp
    @if ($profileNotesReady && ($activeProfileNote || $r6Me))
        <style>
            .profil .buyuk-k .profile-thought{position:absolute;z-index:4;left:0;bottom:calc(100% + 46px);width:max-content;max-width:min(240px,calc(100vw - 48px));min-width:90px;box-sizing:border-box;padding:12px 15px;border:0;border-radius:19px;background:var(--card,#fff);color:var(--ink,#111);box-shadow:0 2px 12px #00000018;font:500 13px/1.4 var(--font,inherit);text-align:center;overflow:visible;overflow-wrap:anywhere;white-space:normal}
            .profil .buyuk-k .profile-thought::before,.profil .buyuk-k .profile-thought::after{content:"";position:absolute;border-radius:50%;background:inherit;pointer-events:none}
            .profil .buyuk-k .profile-thought::before{width:19px;height:19px;left:33px;bottom:-10px}
            .profil .buyuk-k .profile-thought::after{width:11px;height:11px;left:44px;bottom:-23px}
            html[data-theme=dark] .profil .buyuk-k .profile-thought{background:#252527;color:#f7f7f7}
            .profil .buyuk-k button.profile-thought{cursor:pointer;transition:transform .15s}
            .profil .buyuk-k button.profile-thought:active{transform:scale(.96)}
            .profil .buyuk-k button.profile-thought:focus-visible{outline:2px solid var(--accent);outline-offset:3px}
            .profile-note-dialog{position:fixed;inset:0;margin:auto;width:min(420px,calc(100vw - 32px));height:fit-content;max-height:calc(100dvh - 32px);overflow:auto;border:0;border-radius:24px;padding:22px;box-sizing:border-box;background:var(--card,#fff);color:var(--ink,#111)}
            .profile-note-dialog::backdrop{background:#0008;backdrop-filter:blur(8px)}
            .profile-note-dialog .note-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px}
            .profile-note-dialog h2{font-size:18px;margin:0}
            .profile-note-dialog .note-close{display:grid;place-items:center;width:34px;height:34px;border:0;border-radius:50%;background:var(--chip);color:var(--ink);cursor:pointer}
            .profile-note-dialog .note-close svg{width:18px;height:18px}
            .profile-note-dialog textarea{display:block;box-sizing:border-box;width:100%;min-height:92px;padding:12px;border:1px solid var(--line);border-radius:14px;background:var(--chip);color:var(--ink);font:inherit;resize:vertical}
            .profile-note-dialog .note-info{display:flex;justify-content:space-between;gap:8px;margin:10px 0 18px;color:var(--muted);font-size:12px}
            .profile-note-dialog .note-actions{display:flex;justify-content:flex-end;align-items:center;gap:10px}
            .profile-note-dialog .note-actions button{border:0;border-radius:999px;padding:10px 18px;font:600 14px/1.3 var(--font,inherit);cursor:pointer;background:var(--chip);color:var(--ink)}
            .profile-note-dialog .note-actions .note-save{background:var(--accent);color:#fff}
            .profile-note-dialog button:active{transform:scale(.95)}
            html:has(.profile-note-dialog[open]),html:has(.profile-note-dialog[open]) body{overflow:hidden!important}
        </style>
    @endif
    @if ($profileNotesReady && $r6Me)
        <dialog class="profile-note-dialog" id="profile-note-dialog" aria-labelledby="profile-note-title">
            <div class="note-head"><h2 id="profile-note-title">Profil notu</h2><button class="note-close" type="button" data-note-close aria-label="Kapat"><x-redesign.icon name="x" /></button></div>
            <form id="profile-note-form" method="POST" action="{{ route('profiles.note.update') }}">
                @csrf
                <textarea id="profile-note-text" name="profile_note" maxlength="80" required aria-label="Profil notu" placeholder="Ne düşünüyorsun?">{{ old('profile_note', $activeProfileNote) }}</textarea>
                <div class="note-info"><span>24 saat boyunca profilinde görünür.</span><span id="profile-note-count">0/80</span></div>
                @error('profile_note')<p role="alert">{{ $message }}</p>@enderror
            </form>
            @if ($activeProfileNote)
                <form id="profile-note-delete" method="POST" action="{{ route('profiles.note.delete') }}">@csrf @method('DELETE')</form>
            @endif
            <div class="note-actions">
                @if ($activeProfileNote)<button type="submit" form="profile-note-delete">Sil</button>@endif
                <button class="note-save" type="submit" form="profile-note-form">Paylaş</button>
            </div>
        </dialog>
        <script>
            (() => {
                const dialog = document.getElementById('profile-note-dialog');
                const field = document.getElementById('profile-note-text');
                const count = document.getElementById('profile-note-count');
                if (!dialog || !field || !count) return;
                const update = () => { count.textContent = field.value.length + '/80'; };
                update();
                field.addEventListener('input', update);
                document.addEventListener('click', event => {
                    if (event.target.closest('[data-note-open]') && !dialog.open) dialog.showModal();
                    if (event.target.closest('[data-note-close]') || event.target === dialog) dialog.close();
                });
            })();
        </script>
    @endif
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
                    <button type="button" class="profile-thought" data-note-open aria-label="{{ $activeProfileNote ? 'Profil notunu düzenle' : 'Profil notu ekle' }}">{{ $activeProfileNote ?: 'Not bırak…' }}</button>
                @elseif ($activeProfileNote)
                    <span class="profile-thought">{{ $activeProfileNote }}</span>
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
