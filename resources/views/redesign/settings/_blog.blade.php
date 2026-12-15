{{-- Ayarlar > Blog ayarları: profilin başlığı, açıklaması, takma adı, bağlantıları (SettingsController@updateProfile)
     ve yazılarına kimin yorum yapabileceği (AccountSettingsController@updateComments). --}}
@include('settings._durum')
<section class="kart bolum-k ayar-b">
    @include('settings._bas', ['baslik' => 'Blog ayarları', 'aciklama' => 'Profilinde ve yazılarının yanında görünen ad, açıklama ve bağlantılar.'])
    <form method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        {{-- Profil görünümü: kapak (users.cover_path) + üstüne binen profil fotoğrafı; ikisi de bu formla kaydedilir (SettingsController@updateProfile). --}}
        <div class="alan">
            <div class="et">Profil görünümü<small>kapak ve profil fotoğrafı</small></div>
            <div class="pg-kart">
                <div class="dosya pg-kapak">
                    <span class="pg-kapak-o" data-r6-onizleme>@if ($user->coverUrl())<img src="{{ $user->coverUrl() }}" alt="">@endif</span>
                    <div class="secs pg-kapak-dug">
                        <label class="gri"><x-redesign.icon name="image-plus" />{{ $user->coverUrl() ? 'Kapağı değiştir' : 'Kapak ekle' }}<input type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-r6-dosya aria-label="Kapak fotoğrafı seç"></label>
                        <span class="pg-dosya-ad" data-r6-dosya-ad></span>
                    </div>
                </div>
                <div class="dosya pg-avatar">
                    <span class="pg-avatar-o" data-r6-onizleme><x-redesign.avatar :user="$user" :size="96" /></span>
                    <div class="secs">
                        <label class="pg-avatar-dug" title="{{ $user->isPro() ? 'Fotoğraf / video seç' : 'Fotoğraf seç' }}"><x-redesign.icon name="camera" /><input type="file" name="avatar" accept="{{ $user->isPro() ? 'image/jpeg,image/png,image/gif,video/mp4,video/quicktime,video/webm' : 'image/jpeg,image/png' }}" data-r6-dosya aria-label="{{ $user->isPro() ? 'Profil fotoğrafı ya da videosu seç' : 'Profil fotoğrafı seç' }}"></label>
                        <span class="pg-dosya-ad" data-r6-dosya-ad></span>
                    </div>
                </div>
                <div class="pg-alt">
                    <p><b>Profil fotoğrafı:</b> {{ $user->isPro() ? 'JPG, PNG (2 MB); GIF veya video (en fazla 5 saniye, 10 MB)' : 'JPG, PNG (2 MB). Hareketli profil PRO üyelerine özeldir.' }}</p>
                    <p><b>Kapak:</b> JPG, PNG veya WEBP, en fazla 4 MB · en iyi boyut 1280 × 400</p>
                    @if ($user->avatar_path || ($user->cover_path ?? null))
                        <div class="pg-kaldir">
                            @if ($user->avatar_path)
                                <label class="onay"><input type="checkbox" name="delete_avatar" value="1"><span class="kutucuk"><x-redesign.icon name="check" /></span>Fotoğrafı kaldır</label>
                            @endif
                            @if ($user->cover_path ?? null)
                                <label class="onay"><input type="checkbox" name="delete_cover" value="1"><span class="kutucuk"><x-redesign.icon name="check" /></span>Kapağı kaldır</label>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="alan">
            <label class="et" for="ayar-ad">Başlık<small>adın ya da blogunun adı</small></label>
            <span class="girdi"><input id="ayar-ad" type="text" name="full_name" value="{{ old('full_name', $user->full_name ?: $user->displayName()) }}" maxlength="255" required></span>
        </div>
        <div class="alan">
            <label class="et" for="ayar-kadi">Takma ad <a href="{{ route('settings.section', 'pro') }}" aria-label="PRO abonelik" style="display:inline-flex;margin-left:6px"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 660 200" width="34" height="11" role="img" aria-label="PRO" style="vertical-align:middle;flex:none"><rect width="660" height="200" rx="40" fill="#0062F5"/><g transform="translate(30 30)" fill="#FFFFFF" fill-rule="evenodd"><path d="M14 10 H160 Q200 10 200 48 V58 Q200 96 160 96 H64 V118 Q64 130 52 130 H14 Q2 130 2 118 V22 Q2 10 14 10 Z M64 50 H148 Q153 50 153 55 Q153 60 148 60 H64 Q59 60 59 55 Q59 50 64 50 Z"/><path d="M218 10 H364 Q404 10 404 48 V58 Q404 87 372 94 L402 122 Q410 130 398 130 H342 Q334 130 328 124 L296 96 H268 V118 Q268 130 256 130 H218 Q206 130 206 118 V22 Q206 10 218 10 Z M268 50 H352 Q357 50 357 55 Q357 60 352 60 H268 Q263 60 263 55 Q263 50 268 50 Z"/><path d="M450 10 H558 Q598 10 598 50 V90 Q598 130 558 130 H450 Q410 130 410 90 V50 Q410 10 450 10 Z M470 50 H538 Q548 50 548 60 V80 Q548 90 538 90 H470 Q460 90 460 80 V60 Q460 50 470 50 Z"/></g></svg></a></label>
            <span class="girdi"><span class="on-ek">@</span><input id="ayar-kadi" type="text" name="username" value="{{ $user->isPro() ? old('username', $user->username) : $user->username }}" maxlength="30" @if ($user->isPro()) required @else disabled @endif autocomplete="username" spellcheck="false" autocapitalize="off"></span>
            @unless ($user->isPro())<p class="ipucu">Takma adını değiştirmek için <a href="{{ route('settings.section', 'pro') }}" style="color:var(--accent)">PRO üyeliğine geç.</a></p>@endunless
            <p class="ipucu">Profil adresin: {{ route('profiles.show', $user->username ?: $user->id) }}</p>
        </div>
        <div class="alan">
            <label class="et" for="ayar-aciklama">Açıklama<small>isteğe bağlı</small></label>
            <textarea class="girdi" id="ayar-aciklama" name="bio" rows="4" maxlength="2000" placeholder="Kendinden ya da blogundan kısaca bahset">{{ old('bio', $user->bio) }}</textarea>
        </div>
        <div class="alan">
            <label class="et" for="ayar-imza">İmza<small>isteğe bağlı</small></label>
            <span class="girdi"><input id="ayar-imza" type="text" name="signature" value="{{ old('signature', $user->signature) }}" maxlength="500" placeholder="Yorumlarının altında görünen kısa yazı"></span>
        </div>
        <div class="alan">
            <label class="et" for="ayar-site">Web sitesi<small>isteğe bağlı</small></label>
            <span class="girdi"><x-redesign.icon name="globe" /><input id="ayar-site" type="url" name="website" value="{{ old('website', $user->website) }}" maxlength="2048" placeholder="https://"></span>
        </div>
        @if (\App\Support\SchemaFeatures::has('users', 'support_url'))
            <div class="alan">
                <label class="et" for="ayar-destek">Destek bağlantısı<small>isteğe bağlı</small></label>
                <span class="girdi"><x-redesign.icon name="heart" /><input id="ayar-destek" type="url" name="support_url" value="{{ old('support_url', $user->support_url) }}" maxlength="255" placeholder="https://" inputmode="url"></span>
                <p class="ipucu">Bağış, Patreon ya da kahve ısmarla sayfan. Yazılarının altında "Yazarı destekle" düğmesi olarak görünür.</p>
            </div>
        @endif
        <div class="iki">
            <div class="alan">
                <label class="et" for="ayar-ig">Instagram</label>
                <span class="girdi"><span class="on-ek">@</span><input id="ayar-ig" type="text" name="instagram" value="{{ old('instagram', $user->instagram) }}" maxlength="100" placeholder="kullanıcı adı"></span>
            </div>
            <div class="alan">
                <label class="et" for="ayar-tg">Telegram</label>
                <span class="girdi"><span class="on-ek">@</span><input id="ayar-tg" type="text" name="telegram" value="{{ old('telegram', $user->telegram) }}" maxlength="100" placeholder="kullanıcı adı"></span>
            </div>
        </div>
        <div class="iki">
            <div class="alan">
                <label class="et" for="ayar-th">Threads</label>
                <span class="girdi"><span class="on-ek">@</span><input id="ayar-th" type="text" name="threads" value="{{ old('threads', $user->threads) }}" maxlength="100" placeholder="kullanıcı adı"></span>
            </div>
            <div class="alan">
                <label class="et" for="ayar-yt">YouTube</label>
                <span class="girdi"><span class="on-ek">@</span><input id="ayar-yt" type="text" name="youtube" value="{{ old('youtube', $user->youtube) }}" maxlength="100" placeholder="kanal adı"></span>
            </div>
        </div>
        <div class="dug-sira"><button class="mavi b" type="submit">Kaydet</button></div>
    </form>
</section>

