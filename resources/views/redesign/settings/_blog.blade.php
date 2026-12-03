{{-- Ayarlar > Blog ayarları: profilin başlığı, açıklaması, takma adı, bağlantıları (SettingsController@updateProfile)
     ve yazılarına kimin yorum yapabileceği (AccountSettingsController@updateComments). --}}
@php
    $r6Politika = old('comment_policy', $user->comment_policy ?? 'everyone');
@endphp
@include('settings._durum')
<section class="kart bolum-k ayar-b">
    @include('settings._bas', ['baslik' => 'Blog ayarları', 'aciklama' => 'Profilinde ve yazılarının yanında görünen ad, açıklama ve bağlantılar.'])
    <form method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        <div class="alan">
            <div class="dosya">
                <span class="onizleme yuvarlak-o" data-r6-onizleme><x-redesign.avatar :user="$user" :size="72" /></span>
                <div class="bilgi">
                    <b>Profil fotoğrafı</b>
                    <span>JPG, PNG veya GIF, en fazla 2 MB</span>
                    <div class="secs">
                        <label class="gri"><x-redesign.icon name="image-plus" />Fotoğraf seç<input type="file" name="avatar" accept="image/jpeg,image/png,image/gif" data-r6-dosya></label>
                        <span data-r6-dosya-ad>Dosya seçilmedi</span>
                        @if ($user->avatar_path)
                            <label class="onay"><input type="checkbox" name="delete_avatar" value="1"><span class="kutucuk"><x-redesign.icon name="check" /></span>Fotoğrafı kaldır</label>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        {{-- Kapak fotoğrafı: profilin üstündeki bant (users.cover_path). Aynı formla kaydedilir (SettingsController@updateProfile). --}}
        <div class="alan">
            <div class="dosya kapak-sec">
                <span class="onizleme kapak-o" data-r6-onizleme>@if ($user->coverUrl())<img src="{{ $user->coverUrl() }}" alt="">@endif</span>
                <div class="bilgi">
                    <b>Kapak fotoğrafı</b>
                    <span>Profilinin üstünde görünür. JPG, PNG veya WEBP, en fazla 4 MB; en iyisi 1280 × 400</span>
                    <div class="secs">
                        <label class="gri"><x-redesign.icon name="image-plus" />Kapak seç<input type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-r6-dosya></label>
                        <span data-r6-dosya-ad>Dosya seçilmedi</span>
                        @if ($user->cover_path ?? null)
                            <label class="onay"><input type="checkbox" name="delete_cover" value="1"><span class="kutucuk"><x-redesign.icon name="check" /></span>Kapağı kaldır</label>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="alan">
            <label class="et" for="ayar-ad">Başlık<small>adın ya da blogunun adı</small></label>
            <span class="girdi"><input id="ayar-ad" type="text" name="full_name" value="{{ old('full_name', $user->full_name ?: $user->displayName()) }}" maxlength="255" required></span>
        </div>
        <div class="alan">
            <label class="et" for="ayar-kadi">Takma ad</label>
            <span class="girdi"><span class="on-ek">@</span><input id="ayar-kadi" type="text" name="username" value="{{ old('username', $user->username) }}" maxlength="30" required autocomplete="username" spellcheck="false" autocapitalize="off"></span>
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

<section class="kart bolum-k ayar-b" id="yorumlar">
    <h2>Yorumlar</h2>
    <p class="acik">Yazılarına kimlerin yorum yapabileceğini seç. Sen ve yöneticiler her zaman yazabilir.</p>
    <form method="POST" action="{{ route('settings.comments.update') }}">
        @csrf
        @method('PATCH')
        <div class="secenekler">
            @foreach (['everyone' => 'Okuyan herkes yorum yapabilir', 'followers' => 'Seni takip edenler yorum yapabilir', 'nobody' => 'Yazılarının altında yorum alanı kapalı olur'] as $r6Deger => $r6Aciklama)
                <label class="secenek">
                    <input type="radio" name="comment_policy" value="{{ $r6Deger }}" @checked($r6Politika === $r6Deger)>
                    <i class="nokta-r"></i>
                    <span class="g"><b>{{ \App\Support\CommentPolicy::OPTIONS[$r6Deger] }}</b><span>{{ $r6Aciklama }}</span></span>
                </label>
            @endforeach
        </div>
        <div class="dug-sira"><button class="mavi b" type="submit">Kaydet</button></div>
    </form>
</section>
