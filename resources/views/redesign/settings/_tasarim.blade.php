{{-- Ayarlar > Tasarım: açık, koyu ya da sistemin teması; Pro için vurgu rengi (AccountSettingsController@updateAppearance).
     Seçim kaydedilmeden önce sayfada hemen denenir (settings/_betikler). --}}
@php
    $r6Tema = old('theme', $user->theme ?? 'system');
    $r6Pro = $user->isPro();
    $r6Renk = old('accent', $user->accent ?? 'mavi');
    $r6Renkler = config('redesign.accents', []);
    $r6OzelSecili = $r6Pro && is_string($r6Renk) && preg_match('/\A#[0-9a-fA-F]{6}\z/', $r6Renk);
    $r6OzelRenk = $r6OzelSecili ? $r6Renk : '#0B5DD7';
@endphp
@include('settings._durum')
<section class="kart bolum-k ayar-b">
    @include('settings._bas', ['baslik' => 'Tasarım', 'aciklama' => 'Sitenin bu hesapta nasıl görüneceğini seç. Seçimin bütün cihazlarında geçerli olur.'])
    <form method="POST" action="{{ route('settings.appearance.update') }}" data-r6-gorunus-form>
        @csrf
        @method('PATCH')
        <div class="alan">
            <div class="et">Tema</div>
            <div class="tema-sec">
                @foreach (['light' => 'Açık', 'dark' => 'Koyu', 'system' => 'Sistem'] as $r6Deger => $r6Ad)
                    <label class="tema-k">
                        <input type="radio" name="theme" value="{{ $r6Deger }}" @checked($r6Tema === $r6Deger)>
                        <span @class(['tema-o', $r6Deger])><i></i><i></i><i></i></span>
                        <span class="ad"><i class="nokta-r"></i>{{ $r6Ad }}</span>
                    </label>
                @endforeach
            </div>
            <p class="ipucu">Sistem, telefonunun ya da bilgisayarının açık-koyu ayarını izler.</p>
        </div>

        <div class="alan">
            <div class="et">Özel temalar @unless ($r6Pro)<span class="cip-d mavi-c">Pro</span>@endunless</div>
            <div @class(['renk-sec', 'kapali' => ! $r6Pro])>
                @foreach ($r6Renkler as $r6Anahtar => $r6R)
                    <label class="renk-k" title="{{ $r6R['name'] }}">
                        <input type="radio" name="accent" value="{{ $r6Anahtar }}" @checked($r6Renk === $r6Anahtar) @disabled(! $r6Pro && $r6Anahtar !== 'mavi') data-acik="{{ $r6R['light'] }}" data-koyu="{{ $r6R['dark'] }}">
                        <span class="renk" style="--r-acik: {{ $r6R['light'] }}; --r-koyu: {{ $r6R['dark'] }}"><x-redesign.icon name="check" /></span>
                        <span class="ad">{{ $r6R['name'] }}</span>
                    </label>
                @endforeach
                <label class="renk-k r6-custom-accent" title="Kendi rengini seç">
                    <input type="radio" name="accent" value="{{ $r6OzelRenk }}" data-custom-accent data-acik="{{ $r6OzelRenk }}" data-koyu="{{ $r6OzelRenk }}" @checked($r6OzelSecili) @disabled(!$r6Pro)>
                    <span class="renk r6-custom-swatch" style="--r-acik:{{ $r6OzelRenk }};--r-koyu:{{ $r6OzelRenk }}"><x-redesign.icon name="check" /></span>
                    <span class="ad">Özel renk</span>
                </label>
            </div>
            @if ($r6Pro)
                <div class="r6-custom-color-panel">
                    <div class="r6-custom-color-field">
                        <label for="r6CustomColor">Kendi rengini seç</label>
                        <input type="color" id="r6CustomColor" value="{{ $r6OzelRenk }}" aria-label="Özel tema rengini seç">
                        <output id="r6CustomColorValue" for="r6CustomColor">{{ strtoupper($r6OzelRenk) }}</output>
                    </div>
                    <p class="ipucu">Renk anında önizlenir. Kalıcı yapmak için Kaydet'e bas.</p>
                </div>
            @endif
            @unless ($r6Pro)
                <p class="ipucu">Vurgu rengini değiştirmek Pro aboneler içindir. <a href="{{ route('settings.section', 'pro') }}">Pro'ya bak</a></p>
            @endunless
        </div>
        @if (\App\Support\SchemaFeatures::has('users', 'avatar_frame'))
            @php
                $r6Cerceve = old('avatar_frame', $user->avatar_frame ?: 'varsayilan');
                $r6CerceveOzel = is_string($r6Cerceve) && preg_match('/\A#[0-9a-fA-F]{6}\z/', $r6Cerceve) && ! array_key_exists(strtoupper($r6Cerceve), \App\Models\User::AVATAR_FRAMES);
                $r6CerceveOzelRenk = $r6CerceveOzel ? strtoupper($r6Cerceve) : '#2AA8FF';
                $r6CerceveSimdi = $r6Pro ? ($user->avatarFrameColor() ?? '') : \App\Models\User::AVATAR_FRAME_DEFAULT;
            @endphp
            <div class="alan" data-r6-cerceve-alan>
                <div class="et">Profil çerçevesi @unless ($r6Pro)<span class="cip-d mavi-c">Pro</span>@endunless</div>
                <div class="r6-cerceve-onizleme">
                    <x-redesign.avatar :user="$user" :size="64" data-r6-cerceve-onizleme />
                    <p class="ipucu">PRO üyelerin profil fotoğrafı her yerde parlayan bir çerçeveyle görünür. Rengini buradan seç.</p>
                </div>
                <div @class(['renk-sec', 'kapali' => ! $r6Pro])>
                    <label class="renk-k" title="Varsayılan">
                        <input type="radio" name="avatar_frame" value="varsayilan" data-cerceve="{{ \App\Models\User::AVATAR_FRAME_DEFAULT }}" @checked(in_array($r6Cerceve, ['varsayilan', ''], true) || $r6Cerceve === null) @disabled(! $r6Pro)>
                        <span class="renk" style="--r-acik:{{ \App\Models\User::AVATAR_FRAME_DEFAULT }};--r-koyu:{{ \App\Models\User::AVATAR_FRAME_DEFAULT }}"><x-redesign.icon name="check" /></span>
                        <span class="ad">Varsayılan</span>
                    </label>
                    @foreach (array_slice(\App\Models\User::AVATAR_FRAMES, 1, null, true) as $r6CRenk => $r6CAd)
                        <label class="renk-k" title="{{ $r6CAd }}">
                            <input type="radio" name="avatar_frame" value="{{ $r6CRenk }}" data-cerceve="{{ $r6CRenk }}" @checked(strtoupper((string) $r6Cerceve) === $r6CRenk) @disabled(! $r6Pro)>
                            <span class="renk" style="--r-acik:{{ $r6CRenk }};--r-koyu:{{ $r6CRenk }}"><x-redesign.icon name="check" /></span>
                            <span class="ad">{{ $r6CAd }}</span>
                        </label>
                    @endforeach
                    <label class="renk-k" title="Tema rengim">
                        <input type="radio" name="avatar_frame" value="tema" data-cerceve="tema" @checked($r6Cerceve === 'tema') @disabled(! $r6Pro)>
                        <span class="renk r6-cerceve-tema"><x-redesign.icon name="check" /></span>
                        <span class="ad">Tema rengim</span>
                    </label>
                    <label class="renk-k" title="Kendi rengini seç">
                        <input type="radio" name="avatar_frame" value="{{ $r6CerceveOzelRenk }}" data-cerceve="{{ $r6CerceveOzelRenk }}" data-r6-cerceve-ozel @checked($r6CerceveOzel) @disabled(! $r6Pro)>
                        <span class="renk r6-custom-swatch" style="--r-acik:{{ $r6CerceveOzelRenk }};--r-koyu:{{ $r6CerceveOzelRenk }}"><x-redesign.icon name="check" /></span>
                        <span class="ad">Özel renk</span>
                    </label>
                    <label class="renk-k" title="Çerçevesiz">
                        <input type="radio" name="avatar_frame" value="kapali" data-cerceve="" @checked($r6Cerceve === 'kapali') @disabled(! $r6Pro)>
                        <span class="renk r6-cerceve-yok"><x-redesign.icon name="check" /></span>
                        <span class="ad">Kapalı</span>
                    </label>
                </div>
                @if ($r6Pro)
                    <div class="r6-custom-color-panel">
                        <div class="r6-custom-color-field">
                            <label for="r6CerceveRenk">Çerçeve rengi</label>
                            <input type="color" id="r6CerceveRenk" value="{{ $r6CerceveOzelRenk }}" aria-label="Özel çerçeve rengini seç" data-r6-cerceve-renk>
                            <output for="r6CerceveRenk" data-r6-cerceve-deger>{{ $r6CerceveOzelRenk }}</output>
                        </div>
                    </div>
                @else
                    <p class="ipucu">Profil çerçevesi Pro aboneler içindir. <a href="{{ route('settings.section', 'pro') }}">Pro'ya bak</a></p>
                @endif
                @error('avatar_frame')<p class="ipucu" role="alert" style="color:var(--red)">{{ $message }}</p>@enderror
            </div>
        @endif
        <div class="dug-sira"><button class="mavi b" type="submit">Kaydet</button></div>
    </form>
</section>

@if (class_exists(\App\Support\PersonalAppIcon::class) && \Illuminate\Support\Facades\Route::has('settings.app-icon') && \Illuminate\Support\Facades\Route::has('pwa.personal-icon'))
<section class="kart bolum-k ayar-b">
    <h2>Uygulama simgesi <span class="cip-d mavi-c">PRO</span></h2>
    <p class="acik">Ografi'nin simgesini bu cihazda kişiselleştir.</p>
    <form method="POST" action="{{ route('settings.app-icon') }}">
        @csrf
        <div class="r6-app-icon-grid">
            @foreach (\App\Support\PersonalAppIcon::OPTIONS as $key => [$label,$bg,$fg])
                <label class="r6-app-icon-option">
                    <input type="radio" name="icon" value="{{ $key }}" @checked(\App\Support\PersonalAppIcon::selected(request()) === $key) @disabled(!$r6Pro && $key !== 'classic')>
                    <img src="{{ $key === 'classic' ? \App\Http\Controllers\PwaIconController::manifestIcons(\App\Models\SiteSetting::current())[0]['src'] : route('pwa.personal-icon',['variant'=>$key,'size'=>192]) }}" alt="" width="64" height="64" loading="lazy">
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
        @unless($r6Pro)<p class="ipucu">Özel simgeler PRO üyelerine açıktır. <a href="{{ route('pro.index') }}">PRO'yu incele</a></p>@endunless
        <div class="dug-sira"><button class="mavi b" type="submit">Kaydet</button></div>
    </form>
    <p class="ipucu"><b>iPhone / iPad:</b> Simgeyi kaydettikten sonra Safari'de Ografi'yi aç. Paylaş → Ana Ekrana Ekle → Web Uygulaması Olarak Aç. Mevcut ana ekran simgesi otomatik değişmeyebilir; yeni simgeyi kontrol ettikten sonra eskisini kaldırabilirsin. Kaldırma işlemi yerel verileri ve bildirim izinlerini etkileyebilir.</p>
    <p class="ipucu"><b>Android:</b> Tarayıcıdan eklenen uygulamalarda simge güncellemesi tarayıcıya bağlıdır. Google Play sürümünün simgesi bu ayarla değişmez.</p>
</section>
<style>
.r6-app-icon-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(88px,1fr));gap:10px;margin:16px 0}
.r6-app-icon-option{position:relative;display:grid;justify-items:center;gap:8px;padding:12px 6px;border:1px solid var(--line);border-radius:12px;cursor:pointer;font-size:13px}
.r6-app-icon-option img{border-radius:15px;object-fit:contain;box-shadow:0 0 0 1px var(--line)}
.r6-app-icon-option input{position:absolute;opacity:0;width:1px;height:1px}
.r6-app-icon-option:has(input:checked){border-color:var(--accent);background:var(--chip)}
.r6-app-icon-option:has(input:focus-visible){outline:2px solid var(--accent)}
.r6-app-icon-option:has(input:disabled){opacity:.55;cursor:default}
</style>

@endif

<style>
.r6-custom-color-panel{display:none}
.renk-sec:has([data-custom-accent]:checked) + .r6-custom-color-panel{display:block}
.r6-custom-color-field{display:flex;align-items:center;flex-wrap:wrap;gap:10px;margin-top:14px;font-size:14px}
.r6-custom-color-field input[type=color]{width:42px;height:34px;padding:2px;border:1px solid var(--line);border-radius:8px;background:var(--card);cursor:pointer}
.r6-custom-color-field output{font-size:13px;color:var(--muted);font-variant-numeric:tabular-nums}
.r6-custom-accent:not(:has(input:checked)) .r6-custom-swatch{background:conic-gradient(#f05252,#f4b842,#40bf78,#3283ef,#a56aee,#f05252)}
</style>
