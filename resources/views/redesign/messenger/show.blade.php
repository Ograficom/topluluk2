@extends('layouts.app')

{{--
    Sohbet (yeni tasarım): bir konuşma. Veriler CommunityController@showConversation'dan gelir: conversation, other (karşıdaki
    kişi), messages (en eskiden en yeniye, 50'şer), messageUsageCount, messageUsagePercent.
    Gönderme, düzenleme, silme, dosya ve GIF eki, alıntı eski sayfadaki formlarla ve alanlarla aynı: messenger.messages.store
    (body, attachment, gif_url), messenger.messages.update ve .delete, messenger.gifs.search, messenger.messages.attachment.
    Masaüstünde sağda kişi kartı ve paylaşılan medya (bütün konuşmadan); dar ekranda "Kullanıcı bilgisi" ile açılan panel.
    Telefonda tam ekran: üst çubuk gizlenir (body.is-messenger-conversation, ana iskelet ekler), alt menü zaten yok.
--}}

@section('r6', '1')
@section('r6-sag-yok', '1')
@section('title', ($other?->displayName() ?? 'Mesajlaşma').' ile sohbet')

@section('content')
    @php
        $r6Ben = auth()->user();
        // Saatler: kullanıcının seçtiği saat dilimi (Ayarlar), seçmemişse Türkiye saati (sitenin öteki saatleri gibi).
        $r6Tz = filled($r6Ben?->timezone) && $r6Ben->timezone !== 'UTC' && in_array($r6Ben->timezone, timezone_identifiers_list(), true)
            ? $r6Ben->timezone
            : 'Europe/Istanbul';
        $r6Simdi = now($r6Tz);
        $r6Ad = $other?->displayName() ?? 'OgraFi üyesi';
        $r6Profil = $other ? route('profiles.show', $other) : null;
        $r6Cevrim = (bool) $other?->isOnline();
        $r6Durum = $r6Cevrim
            ? 'Şu anda çevrimiçi'
            : ($other?->last_seen_at ? $other->last_seen_at->locale('tr')->diffForHumans().' aktifti' : 'Aktiflik bilgisi yok');
        $r6GunAdlari = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
        $r6Gun = function ($t) use ($r6Simdi, $r6GunAdlari, $r6Tz): string {
            $t = $t->copy()->timezone($r6Tz);
            if ($t->isSameDay($r6Simdi)) {
                return 'Bugün';
            }
            if ($t->isSameDay($r6Simdi->copy()->subDay())) {
                return 'Dün';
            }
            if ($t->greaterThanOrEqualTo($r6Simdi->copy()->subDays(6)->startOfDay())) {
                return $r6GunAdlari[$t->dayOfWeek];
            }

            return $t->locale('tr')->translatedFormat($t->year === $r6Simdi->year ? 'j F' : 'j F Y');
        };
        $r6Boyut = function ($bayt): string {
            $bayt = (int) $bayt;
            if ($bayt >= 1048576) {
                return number_format($bayt / 1048576, 1, ',', '.').' MB';
            }

            return $bayt >= 1024 ? number_format($bayt / 1024, 0, ',', '.').' KB' : $bayt.' bayt';
        };
        // Mesajdaki bağlantılar tıklanır olur; metnin geri kalanı kaçışlıdır (e()).
        $r6BagDesen = '~(https?://[^\s<>"\']+)~iu';
        $r6Linkle = function (string $metin) use ($r6BagDesen): string {
            $html = '';
            foreach (preg_split($r6BagDesen, $metin, -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $parca) {
                if ($i % 2 === 0) {
                    $html .= e($parca);
                    continue;
                }
                $url = rtrim($parca, '.,;:!?)]}\'"');
                $html .= '<a class="bag" href="'.e($url).'" target="_blank" rel="nofollow noopener noreferrer">'.e($url).'</a>'.e(substr($parca, strlen($url)));
            }

            return $html;
        };
        // "Alıntıla" mesajın başına "> " satırları koyar (eski sayfadaki gibi); bunlar balonun üstünde alıntı olarak gösterilir.
        $r6Parcala = function (?string $govde): array {
            $govde = (string) $govde;
            if (! str_starts_with($govde, '>')) {
                return [null, $govde];
            }
            $satirlar = preg_split('/\R/u', $govde);
            $alinti = [];
            while ($satirlar !== [] && str_starts_with($satirlar[0], '>')) {
                $alinti[] = preg_replace('/^> ?/u', '', array_shift($satirlar));
            }

            return [implode("\n", $alinti), trim(implode("\n", $satirlar))];
        };
        $r6Ek = fn ($m) => route('messenger.messages.attachment', [$conversation, $m]);
        $r6Tur = fn ($m) => (string) $m->attachment_mime;

        // Sağ sütun: bütün konuşmada paylaşılanlar (yalnız bu sayfadaki 50 mesaj değil), en yeniler önde.
        $r6Ekler = $conversation->messages()->reorder()->latest('id')
            ->where(fn ($q) => $q->whereNotNull('attachment_path')->orWhereNotNull('gif_url'))
            ->limit(60)
            ->get();
        $r6Medya = $r6Ekler->filter(fn ($m) => $m->attachment_path && preg_match('~^(image|video)/~', $r6Tur($m)))->take(12);
        $r6Dosyalar = $r6Ekler->filter(fn ($m) => $m->attachment_path && ! preg_match('~^(image|video|audio)/~', $r6Tur($m)))->take(12);
        $r6Sesler = $r6Ekler->filter(fn ($m) => $m->attachment_path && str_starts_with($r6Tur($m), 'audio/'))->take(12);
        $r6Gifler = $r6Ekler->filter(fn ($m) => filled($m->gif_url))->take(12);
        $r6Baglantilar = $conversation->messages()->reorder()->latest('id')
            ->where('body', 'like', '%http%')
            ->limit(100)
            ->pluck('body')
            ->flatMap(function ($govde) use ($r6BagDesen) {
                preg_match_all($r6BagDesen, (string) $govde, $eslesme);

                return array_map(fn ($url) => rtrim($url, '.,;:!?)]}\'"'), $eslesme[1] ?? []);
            })
            ->unique()
            ->take(12)
            ->values();
        $r6YaziSayisi = $other ? $other->posts()->published()->count() : 0;
        $r6Marka = \App\Models\SiteSetting::current()?->brand_name ?? \App\Models\SiteSetting::DEFAULT_BRAND_NAME;

        // Yazı kutusunun emoji seçicisi: eski sayfanın 20 emojisi, sonra tasarımın emoji grupları (config/redesign.php).
        $r6EmojiGruplari = collect([['name' => 'Sık kullanılanlar', 'items' => ['😀', '😂', '🥰', '😍', '😉', '😊', '🤔', '👍', '❤️', '🔥', '🎉', '🙏', '👏', '🥳', '😎', '😭', '🤣', '💙', '✨', '🙌']]])
            ->concat(collect(config('redesign.reactions.groups', []))->except('Popüler')->map(fn ($items, $name) => ['name' => $name, 'items' => $items])->values())
            ->values();
        $r6OncekiGun = null;
    @endphp

    <div class="sohbet-d">
        <section class="kart sohbet-k" aria-label="{{ $r6Ad }} ile sohbet">
            <div class="s-ust">
                <a class="geri-s" href="{{ route('messenger.index') }}" aria-label="Mesaj listesine dön"><x-redesign.icon name="arrow-left" /></a>
                <{{ $r6Profil ? 'a' : 'span' }} class="kim-l" @if ($r6Profil) href="{{ $r6Profil }}" data-open-user-info @endif>
                    <span class="avk">
                        <x-redesign.avatar :user="$other" :size="40" :name="$other ? null : 'OgraFi üyesi'" />
                        @if ($r6Cevrim)<i class="cevrim" title="Çevrimiçi"></i>@endif
                    </span>
                    <span class="kim-s"><b>{{ $r6Ad }}</b><span @class(['durum', 'pasif' => ! $r6Cevrim])>{{ $r6Durum }}</span></span>
                </{{ $r6Profil ? 'a' : 'span' }}>
                <div class="eyl">
                    @if ($r6Profil)
                        <a class="idug" href="{{ $r6Profil }}" aria-label="Profili aç" title="Profili aç"><x-redesign.icon name="user-round" /></a>
                    @endif
                    <span class="acilir sag-ac">
                        <button type="button" class="idug" data-r6-ac="r6SohbetMenu" aria-expanded="false" aria-haspopup="menu" aria-controls="r6SohbetMenu" aria-label="Sohbet seçenekleri"><x-redesign.icon name="ellipsis-vertical" /></button>
                        <span class="menu-k" id="r6SohbetMenu" role="menu" hidden>
                            <button type="button" class="dar-g" role="menuitem" data-open-user-info><x-redesign.icon name="circle-user" />Kullanıcı bilgisi</button>
                            <a href="#dialog-message" role="menuitem" data-mesaja-git><x-redesign.icon name="pencil" />Bir mesaj yazın</a>
                            <a href="{{ route('messenger.index') }}" role="menuitem"><x-redesign.icon name="messages-square" />Mesaj listesi</a>
                            <form action="{{ route('messenger.conversations.action', $conversation) }}" method="POST" data-okunmadi data-sonra="{{ route('messenger.index') }}">
                                @csrf
                                <input type="hidden" name="action" value="unread">
                                <button type="submit" role="menuitem"><x-redesign.icon name="mail" />Okunmamış olarak işaretle</button>
                            </form>
                            <form action="{{ route('messenger.conversations.action', $conversation) }}" method="POST" data-delete-conversation>
                                @csrf
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" role="menuitem" class="kirmizi"><x-redesign.icon name="trash-2" />Konuşmayı sil</button>
                            </form>
                            <hr>
                            @if (auth()->user()->isPro())
                <span class="kullanim"><span>Mesaj kullanımı</span><b>Sınırsız · Pro</b></span>
            @else
                <span class="kullanim">
                                <span>Günlük mesaj kullanımı</span>
                                <b>{{ $messageUsageCount }} / 50 mesaj</b>
                                <span class="cubuk" role="progressbar" aria-label="Mesaj kullanım oranı" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $messageUsagePercent }}"><i style="width:{{ $messageUsagePercent }}%"></i></span>
                            </span>
            @endif
                        </span>
                    </span>
                </div>
            </div>

            <div class="mesajlar-a" id="pmMessages">
                @unless ($messages->onFirstPage())
                    <div class="sayfa-s"><a class="gri" href="{{ $messages->previousPageUrl() }}" rel="prev"><x-redesign.icon name="chevron-up" />Daha eski mesajlar</a></div>
                @endunless

                @forelse ($messages as $message)
                    @php
                        $mine = (int) $message->user_id === (int) $r6Ben->id;
                        $zaman = $message->created_at->copy()->timezone($r6Tz);
                        [$alinti, $metin] = $r6Parcala($message->body);
                        $mime = $r6Tur($message);
                        $resim = $message->attachment_path && str_starts_with($mime, 'image/');
                        $gif = filled($message->gif_url);
                        $foto = blank($message->body) && (($resim && ! $gif) || ($gif && ! $message->attachment_path));
                        $menuVar = filled($message->body) || $mine || $message->user;
                        $menuId = 'r6Msj'.$message->id;
                        $yeniGun = $zaman->toDateString() !== $r6OncekiGun;
                        $r6OncekiGun = $zaman->toDateString();
                    @endphp
                    @if ($yeniGun)
                        <span class="gun-m">{{ $r6Gun($zaman) }}</span>
                    @endif
                    <div @class(['balon', $mine ? 'b' : 'o', 'foto' => $foto]) id="mesaj-{{ $message->id }}" data-message-id="{{ $message->id }}" data-message-bubble>
                        @if ($alinti !== null)<div class="ali">{{ $alinti }}</div>@endif
                        @if (filled($metin))<div class="metin">{!! $r6Linkle($metin) !!}</div>@endif
                        @if ($message->attachment_path)
                            @if ($resim)
                                <a class="ek-g" href="{{ $r6Ek($message) }}" title="{{ $message->attachment_name }}"><img src="{{ $r6Ek($message) }}" alt="{{ $message->attachment_name ?: 'Fotoğraf' }}" loading="lazy"></a>
                            @else
                                <a class="ek-d" href="{{ $r6Ek($message) }}">
                                    <span class="ikon-k"><x-redesign.icon :name="str_starts_with($mime, 'video/') ? 'film' : (str_starts_with($mime, 'audio/') ? 'music' : 'file-text')" /></span>
                                    <span class="g"><b>{{ $message->attachment_name ?: 'Dosya' }}</b><span>{{ $r6Boyut($message->attachment_size) }}</span></span>
                                </a>
                            @endif
                        @endif
                        @if ($gif)<img class="gif" src="{{ $message->gif_url }}" alt="GIF" loading="lazy">@endif
                        <span class="zaman"><time datetime="{{ $message->created_at->toAtomString() }}" title="{{ $zaman->format('d.m.Y, H:i') }}">{{ $zaman->format('H:i') }}</time>@if ($mine)<x-redesign.icon :name="$message->read_at ? 'check-check' : 'check'" /><span class="sr">{{ $message->read_at ? 'Okundu' : 'Gönderildi' }}</span>@endif</span>
                        @if ($menuVar)
                            <span class="acilir msj-menu">
                                <button type="button" class="msj-d" data-r6-ac="{{ $menuId }}" aria-expanded="false" aria-haspopup="menu" aria-controls="{{ $menuId }}" aria-label="Mesaj seçenekleri"><x-redesign.icon name="chevron-down" /></button>
                                <span class="menu-k" id="{{ $menuId }}" role="menu" hidden>
                                    @if (filled($message->body))
                                        <button type="button" role="menuitem" data-quote-message="{{ $message->body }}"><x-redesign.icon name="quote" />Alıntıla</button>
                                    @endif
                                    @if ($mine)
                                        <button type="button" role="menuitem" data-edit-message="{{ $message->id }}"><x-redesign.icon name="pencil" />Düzenle</button>
                                        <form action="{{ route('messenger.messages.delete', [$conversation, $message]) }}" method="POST" data-delete-message>
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" role="menuitem" class="kirmizi"><x-redesign.icon name="trash-2" />Sil</button>
                                        </form>
                                    @elseif ($message->user)
                                        <a href="{{ route('profiles.show', $message->user) }}" role="menuitem"><x-redesign.icon name="user-round" />Profili görüntüle</a>
                                    @endif
                                </span>
                            </span>
                        @endif
                    </div>
                    @if ($mine)
                        <form class="duzenle-f" action="{{ route('messenger.messages.update', [$conversation, $message]) }}" method="POST" data-edit-form="{{ $message->id }}" hidden>
                            @csrf
                            @method('PATCH')
                            <textarea name="body" rows="3" maxlength="5000" required aria-label="Mesajı düzenle">{{ $message->body }}</textarea>
                            <div class="dug-sira">
                                <button type="button" class="gri" data-cancel-edit>Vazgeç</button>
                                <button type="submit" class="mavi">Kaydet</button>
                            </div>
                        </form>
                    @endif
                @empty
                    <div class="sohbet-bos">
                        <img src="{{ asset('assets/redesign/empty-chat.svg') }}?v=4" alt="" width="64" height="64" decoding="async" draggable="false" aria-hidden="true" style="display:block;width:64px;height:64px;max-width:100%;object-fit:contain;flex-shrink:0;margin:0 auto 4px;">
                        <b>Bu konuşmada henüz mesaj yok.</b>
                        <span>İlk mesajı göndererek sohbeti başlat.</span>
                    </div>
                @endforelse

                @if ($messages->hasMorePages())
                    <div class="sayfa-s">
                        <a class="gri" href="{{ $messages->nextPageUrl() }}" rel="next"><x-redesign.icon name="chevron-down" />Daha yeni mesajlar</a>
                        @if ($messages->lastPage() > $messages->currentPage() + 1)
                            <a class="mavi" href="{{ $messages->url($messages->lastPage()) }}">En yeni mesajlar</a>
                        @endif
                    </div>
                @endif
            </div>

            <form class="yazici-f" action="{{ route('messenger.messages.store', $conversation) }}" method="POST" enctype="multipart/form-data" data-yazici>
                @csrf
                <div class="ek-on" data-ek-onizleme hidden>
                    <span class="cip-d" data-attachment-preview hidden><x-redesign.icon name="paperclip" /><span data-ek-ad></span><button type="button" data-clear-attachment aria-label="Dosyayı kaldır"><x-redesign.icon name="x" /></button></span>
                    <span class="cip-d mavi-c" data-gif-selected hidden><img alt="" data-gif-onizleme><span>GIF seçildi</span><button type="button" data-clear-gif aria-label="GIF'i kaldır"><x-redesign.icon name="x" /></button></span>
                </div>
                <div class="yazici">
                    <span class="acilir ek-k">
                        <button type="button" class="yuv" data-attachment-toggle data-r6-ac="r6EkMenu" aria-expanded="false" aria-haspopup="menu" aria-controls="r6EkMenu" aria-label="Dosya ekle" title="Dosya ekle"><x-redesign.icon name="paperclip" /></button>
                        <span class="menu-k" id="r6EkMenu" role="menu" data-attachment-menu hidden>
                            <button type="button" role="menuitem" data-attachment-kind="media"><x-redesign.icon name="image" />Fotoğraf ya da video</button>
                            <button type="button" role="menuitem" data-attachment-kind="file"><x-redesign.icon name="file" />Dosya</button>
                        </span>
                        <input id="dialog-attachment" type="file" name="attachment" aria-label="Dosya seç" hidden>
                    </span>
                    <div class="girdi">
                        <textarea id="dialog-message" name="body" rows="1" maxlength="5000" placeholder="Bir mesaj yazın" aria-label="Mesaj" autocomplete="off">{{ old('body') }}</textarea>
                        <button type="button" class="idug" data-emoji-toggle aria-expanded="false" aria-controls="r6EmojiSec" aria-label="Emoji ve GIF ekle"><x-redesign.icon name="smile" /></button>
                        <div class="tepki-sec yazici-sec" id="r6EmojiSec" role="dialog" aria-label="Emoji ve GIF" data-emoji-picker hidden>
                            <div class="ts-bas">
                                <button type="button" class="ts-sekme gif-t" data-picker-tab="gif" aria-label="GIF ara">GIF</button>
                                <div class="ts-kay">
                                    @foreach ($r6EmojiGruplari as $i => $grup)
                                        <button type="button" @class(['ts-sekme', 'aktif' => $i === 0]) data-b="{{ $i }}" title="{{ $grup['name'] }}" aria-label="{{ $grup['name'] }}">@if ($i === 0)<x-redesign.icon name="clock" />@else<i class="emo">{{ $grup['items'][0] }}</i>@endif</button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="ts-liste" data-emoji-grid>
                                @foreach ($r6EmojiGruplari as $i => $grup)
                                    <div class="ts-grup" data-b="{{ $i }}"><div class="ts-baslik">{{ $grup['name'] }}</div><div class="ts-izgara">@foreach ($grup['items'] as $emoji)<button type="button" data-insert-emoji="{{ $emoji }}" aria-label="{{ $emoji }}"><i class="emo">{{ $emoji }}</i></button>@endforeach</div></div>
                                @endforeach
                            </div>
                            <div class="gif-p" data-gif-panel hidden>
                                <label class="girdi"><x-redesign.icon name="search" /><input type="search" placeholder="GIF ara…" aria-label="GIF ara" autocomplete="off" data-gif-search></label>
                                <div class="gif-s" data-gif-results><p class="bilgi">GIF aramak için yazın.</p></div>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="gif_url" id="dialog-gif-url">
                    <button class="gonder" type="submit" aria-label="Gönder" title="Gönder"><x-redesign.icon name="send-horizontal" /></button>
                </div>
                @foreach (['body', 'attachment', 'gif_url'] as $r6Alan)
                    @error($r6Alan)
                        <p class="hata-y" role="alert">{{ $message }}</p>
                    @enderror
                @endforeach
            </form>
        </section>

        <aside class="sohbet-yan" id="r6Kisi" aria-label="Kullanıcı bilgileri" data-user-info>
            <div class="yan-ic">
                <div class="yan-bas">
                    <button type="button" class="idug" data-close-user-info aria-label="Kapat"><x-redesign.icon name="x" /></button>
                    <b>Kullanıcı bilgisi</b>
                </div>
                <section class="kutu kisi-k">
                    <span class="avk">
                        <x-redesign.avatar :user="$other" :size="72" :name="$other ? null : 'OgraFi üyesi'" />
                        @if ($r6Cevrim)<i class="cevrim" title="Çevrimiçi"></i>@endif
                    </span>
                    <b>{{ $r6Ad }}</b>
                    @if ($other)
                        <span>@if ($other->publicUsername()){{ '@'.$other->publicUsername() }} · @endif{{ number_format($r6YaziSayisi, 0, ',', '.') }} yazı</span>
                    @endif
                    <span @class(['durum', 'pasif' => ! $r6Cevrim])>{{ $r6Durum }}</span>
                    @if ($r6Profil)
                        <a class="gri tam" href="{{ $r6Profil }}"><x-redesign.icon name="user-round" />Profili görüntüle</a>
                    @endif
                </section>
                <section class="kutu paylasilan">
                    <h3>Paylaşılan medya</h3>
                    <span class="seg" role="tablist" aria-label="Paylaşılan içerik">
                        <button type="button" role="tab" class="aktif" aria-selected="true" data-info-tab="media">Medya</button>
                        <button type="button" role="tab" aria-selected="false" data-info-tab="files">Dosyalar</button>
                        <button type="button" role="tab" aria-selected="false" data-info-tab="links">Bağlantılar</button>
                        <button type="button" role="tab" aria-selected="false" data-info-tab="gif">GIF ve ses</button>
                    </span>
                    <div class="yan-panel" role="tabpanel" aria-label="Medya" data-info-panel="media">
                        @if ($r6Medya->isNotEmpty())
                            <div class="medya-iz">
                                @foreach ($r6Medya as $m)
                                    @if (str_starts_with($r6Tur($m), 'image/'))
                                        <a href="{{ $r6Ek($m) }}" title="{{ $m->attachment_name }}"><img src="{{ $r6Ek($m) }}" alt="{{ $m->attachment_name ?: 'Fotoğraf' }}" loading="lazy"></a>
                                    @else
                                        <a class="vid" href="{{ $r6Ek($m) }}" title="{{ $m->attachment_name }}" aria-label="{{ $m->attachment_name ?: 'Video' }}"><x-redesign.icon name="film" /></a>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <p class="yan-bos">Henüz paylaşılan medya yok</p>
                        @endif
                    </div>
                    <div class="yan-panel" role="tabpanel" aria-label="Dosyalar" data-info-panel="files" hidden>
                        @forelse ($r6Dosyalar as $m)
                            <a class="dosya-s" href="{{ $r6Ek($m) }}"><span class="ikon-k"><x-redesign.icon name="file-text" /></span><div><b>{{ $m->attachment_name ?: 'Dosya' }}</b>{{ $r6Boyut($m->attachment_size) }} · {{ $r6Gun($m->created_at) }}</div></a>
                        @empty
                            <p class="yan-bos">Henüz paylaşılan dosya yok</p>
                        @endforelse
                    </div>
                    <div class="yan-panel" role="tabpanel" aria-label="Bağlantılar" data-info-panel="links" hidden>
                        @forelse ($r6Baglantilar as $url)
                            <a class="bag-s" href="{{ $url }}" target="_blank" rel="nofollow noopener noreferrer"><span class="ikon-k"><x-redesign.icon name="link" /></span><span>{{ \Illuminate\Support\Str::limit(preg_replace('~^https?://(www\.)?~i', '', $url), 60) }}</span></a>
                        @empty
                            <p class="yan-bos">Henüz paylaşılan bağlantı yok</p>
                        @endforelse
                    </div>
                    <div class="yan-panel" role="tabpanel" aria-label="GIF ve ses" data-info-panel="gif" hidden>
                        @if ($r6Gifler->isNotEmpty())
                            <div class="medya-iz">
                                @foreach ($r6Gifler as $m)
                                    <img src="{{ $m->gif_url }}" alt="GIF" loading="lazy">
                                @endforeach
                            </div>
                        @endif
                        @foreach ($r6Sesler as $m)
                            <a class="dosya-s" href="{{ $r6Ek($m) }}"><span class="ikon-k"><x-redesign.icon name="music" /></span><div><b>{{ $m->attachment_name ?: 'Ses' }}</b>{{ $r6Boyut($m->attachment_size) }} · {{ $r6Gun($m->created_at) }}</div></a>
                        @endforeach
                        @if ($r6Gifler->isEmpty() && $r6Sesler->isEmpty())
                            <p class="yan-bos">Henüz GIF paylaşılmamış</p>
                        @endif
                    </div>
                </section>
                <div class="sag-alt">{{ $r6Marka }} © {{ now()->year }} · <a href="https://play.google.com/store/apps/details?id=com.ografi.twa" target="_blank" rel="noopener noreferrer">Google Play</a> · <a href="https://www.apple.com/app-store/" target="_blank" rel="noopener noreferrer">App Store</a></div>
            </div>
        </aside>
    </div>
@endsection

@push('head')
<style id="ografi-chat-skeleton-styles">
/* Sohbet iskeleti: sayfa yüklenirken gerçek öğelerin üstüne aynı boyutta yer tutucu çizilir (düzen kaymaz), yüklenince yumuşakça açılır */
.sohbet-k{--sk-taban:#ececec;--sk-parilti:rgba(255,255,255,.6)}
html[data-theme="dark"] .sohbet-k{--sk-taban:#2f3134;--sk-parilti:rgba(255,255,255,.06)}
@keyframes ografi-chat-shimmer{from{background-position:150% 0}to{background-position:-150% 0}}
@keyframes ografi-chat-reveal{from{opacity:.6}to{opacity:1}}
html.ografi-chat-loading .sohbet-k{pointer-events:none}
html.ografi-chat-loading .sohbet-k .geri-s{pointer-events:auto}
html.ografi-chat-loading .sohbet-k :is(
    .s-ust .avk,.s-ust .kim-s > b,.s-ust .kim-s > .durum,.s-ust .eyl .idug,
    .gun-m,.balon,.sohbet-bos > :is(img,b,span),.sayfa-s > a,
    .yazici .yuv,.yazici .girdi,.yazici .gonder
){position:relative;color:transparent!important;box-shadow:none!important}
html.ografi-chat-loading .sohbet-k :is(.s-ust .avk,.s-ust .eyl .idug,.balon,.gun-m,.sayfa-s > a,.sohbet-bos > img,.yazici .yuv,.yazici .girdi,.yazici .gonder) > *{visibility:hidden}
html.ografi-chat-loading .sohbet-k :is(.gun-m,.balon,.sayfa-s > a,.yazici .yuv,.yazici .girdi,.yazici .gonder){background:transparent!important}
html.ografi-chat-loading .sohbet-k :is(
    .s-ust .avk,.s-ust .kim-s > b,.s-ust .kim-s > .durum,.s-ust .eyl .idug,
    .gun-m,.balon,.sohbet-bos > :is(img,b,span),.sayfa-s > a,
    .yazici .yuv,.yazici .girdi,.yazici .gonder
)::after{
    content:"";position:absolute;inset:0;z-index:3;visibility:visible;pointer-events:none;border-radius:999px;
    background:var(--sk-taban) linear-gradient(90deg,transparent 30%,var(--sk-parilti) 50%,transparent 70%);
    background-size:220% 100%;animation:ografi-chat-shimmer 1.6s linear infinite;will-change:background-position
}
/* yazı satırları: ortalanmış ince yuvarlak çizgi, farklı uzunluklarda */
html.ografi-chat-loading .sohbet-k :is(.s-ust .kim-s > b,.s-ust .kim-s > .durum,.sohbet-bos > b,.sohbet-bos > span)::after{inset:50% auto auto 0;height:11px;transform:translateY(-50%)}
html.ografi-chat-loading .sohbet-k .s-ust .kim-s > b::after{width:min(120px,60%);height:13px}
html.ografi-chat-loading .sohbet-k .s-ust .kim-s > .durum::after{width:min(84px,42%);height:9px}
html.ografi-chat-loading .sohbet-k .sohbet-bos > b::after{left:15%;width:70%}
html.ografi-chat-loading .sohbet-k .sohbet-bos > span::after{left:25%;width:50%;height:9px}
html.ografi-chat-loading .sohbet-k .sohbet-bos > img{visibility:hidden}
html.ografi-chat-loading .sohbet-k .sohbet-bos > img::after{border-radius:20px}
/* balonlar: kendi boyutunda, kendi köşeleriyle; foto balonları biraz daha köşeli */
html.ografi-chat-loading .sohbet-k .balon::after{border-radius:inherit}
html.ografi-chat-loading .sohbet-k .balon .msj-menu{display:none}
html.ografi-chat-loading .sohbet-k .s-ust .avk .cevrim{display:none}
html.ografi-chat-loading .sohbet-k .yazici .girdi > .yazici-sec{display:none}
html.ografi-chat-ready .sohbet-k :is(.s-ust,.mesajlar-a,.yazici){animation:ografi-chat-reveal .2s ease-out both}
@media (prefers-reduced-motion:reduce){
    html.ografi-chat-loading .sohbet-k *::after{animation:none!important}
    html.ografi-chat-ready .sohbet-k *{animation:none!important}
}
</style>
<script>
(() => {
    const kok = document.documentElement, yukleniyor = 'ografi-chat-loading', hazir = 'ografi-chat-ready';
    let bekci;
    const ac = () => {
        clearTimeout(bekci);
        if (!kok.classList.contains(yukleniyor)) return;
        kok.classList.remove(yukleniyor);
        kok.classList.add(hazir);
        setTimeout(() => kok.classList.remove(hazir), 240);
    };
    kok.classList.add(yukleniyor);
    bekci = setTimeout(ac, 2500);
    const bekle = () => {
        // yalnız görünen ilk görseller (avatar, son mesajlardaki fotoğraflar) beklenir; geç yüklenenler iskeleti tutmaz
        const gorseller = [...document.querySelectorAll('.sohbet-k .s-ust img, .sohbet-k .mesajlar-a img:not([loading=lazy])')].filter(i => !i.complete);
        if (!gorseller.length) return ac();
        let kalan = gorseller.length;
        const bitti = () => { if (--kalan <= 0) ac(); };
        gorseller.forEach(i => { i.addEventListener('load', bitti, {once:true}); i.addEventListener('error', bitti, {once:true}); });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bekle, {once:true}); else bekle();
    window.addEventListener('pageshow', e => { if (e.persisted) ac(); });
})();
</script>
<style>
/* Sohbet sayfası: telefonda tam ekran, sayfa kaymaz, yalnız mesaj alanı kayar */
@media (max-width:700px){
    html:has(body.is-messenger-conversation),body.is-messenger-conversation{height:100%;overflow:hidden;overscroll-behavior:none}
    body.is-messenger-conversation .akis{padding:0}
    body.is-messenger-conversation .sohbet-d{display:block}
    /* vh/dvh uygulama içi tarayıcıda (WebView) durum ve gezinme çubuklarını da sayıyor, yazma alanı ekranın altına taşıyordu: görünür alana sabitlenir */
    body.is-messenger-conversation .kart.sohbet-k{position:fixed;inset:0;z-index:50;margin:0;border-radius:0;height:auto;min-height:0}
    body.is-messenger-conversation .sohbet-k .s-ust{height:auto;min-height:60px;gap:10px;padding:env(safe-area-inset-top,0px) 8px 0 4px}
    body.is-messenger-conversation .sohbet-k .s-ust .geri-s{width:40px;height:40px}
    body.is-messenger-conversation .sohbet-k .s-ust .kim-l{gap:10px}
    body.is-messenger-conversation .sohbet-k .s-ust .avk .yav{width:36px;height:36px}
    body.is-messenger-conversation .sohbet-k .s-ust .eyl{gap:0}
    body.is-messenger-conversation .sohbet-k .s-ust .eyl .idug{width:40px;height:40px}
    body.is-messenger-conversation .sohbet-k .s-ust .eyl .acilir > .menu-k{width:min(280px,calc(100vw - 16px))}
    body.is-messenger-conversation .sohbet-k .mesajlar-a{padding:12px;-webkit-overflow-scrolling:touch}
    body.is-messenger-conversation .sohbet-k .sohbet-bos{padding-left:24px;padding-right:24px;text-align:center}
    form.yazici-f .yazici{gap:6px;padding:8px 10px calc(8px + env(safe-area-inset-bottom,0px))}
    form.yazici-f .yazici .yuv,form.yazici-f .yazici .gonder{width:40px;height:40px}
    form.yazici-f .yazici .yuv svg{width:20px;height:20px}
    form.yazici-f .yazici .girdi{min-height:40px;padding:0 2px 0 14px}
    form.yazici-f .yazici .girdi > textarea{height:40px;min-height:40px;max-height:120px;padding:9px 0}
    form.yazici-f .yazici .girdi > .idug{width:34px;height:34px;margin-bottom:3px}
    form.yazici-f .yazici .ek-k > .menu-k{bottom:48px;width:min(240px,calc(100vw - 20px))}
    form.yazici-f .yazici .girdi > .yazici-sec{max-width:calc(100vw - 20px);right:-46px}
}
/* Dokunma efekti: sohbetteki butonlar ve balonlar basınca hemen tepki verir (kısa geçiş, tıklama gecikmesi yok) */
body.is-messenger-conversation .sohbet-k :is(.geri-s,.idug,.yuv,.gonder,.kim-l,.menu-k a,.menu-k button,.balon){touch-action:manipulation;-webkit-tap-highlight-color:transparent;transition:transform .08s ease-out,background-color .08s ease-out,opacity .08s ease-out}
body.is-messenger-conversation .sohbet-k :is(.geri-s,.idug){border-radius:50%}
body.is-messenger-conversation .sohbet-k :is(.geri-s,.idug):active{background:var(--chip);transform:scale(.9)}
body.is-messenger-conversation .sohbet-k .yuv:active{transform:scale(.9);filter:brightness(.94)}
body.is-messenger-conversation .sohbet-k .gonder:not(:disabled):active{transform:scale(.88);filter:brightness(.9)}
body.is-messenger-conversation .sohbet-k .kim-l:active{opacity:.6}
body.is-messenger-conversation .sohbet-k .menu-k :is(a,button):active{background:var(--chip)}
body.is-messenger-conversation .sohbet-k .balon:active{transform:scale(.98)}
@media (prefers-reduced-motion:reduce){body.is-messenger-conversation .sohbet-k :is(.geri-s,.idug,.yuv,.gonder,.balon):active{transform:none}}
</style>
<script>document.addEventListener('touchstart',function(){},{passive:true});</script>
@endpush

@push('scripts')
    <script>
        (() => {
            const card = document.querySelector('.sohbet-k');
            if (!card) return;
            const messages = document.getElementById('pmMessages');
            const form = document.querySelector('[data-yazici]');
            const textarea = document.getElementById('dialog-message');
            const fileInput = document.getElementById('dialog-attachment');
            const gifInput = document.getElementById('dialog-gif-url');
            const chips = form?.querySelector('[data-ek-onizleme]');
            const fileChip = form?.querySelector('[data-attachment-preview]');
            const gifChip = form?.querySelector('[data-gif-selected]');
            const picker = form?.querySelector('[data-emoji-picker]');
            const emojiToggle = form?.querySelector('[data-emoji-toggle]');
            const sendButton = form?.querySelector('.gonder');
            const info = document.querySelector('[data-user-info]');
            const touch = window.matchMedia('(hover: none)');
            const narrow = window.matchMedia('(max-width: 1300px)');
            const MAX_FILE = 10 * 1024 * 1024; // sendMessage: attachment en çok 10240 KB

            // Yazı kutusunun boyu sitenin kendi betiğiyle (app.js, "input" olayı) ayarlanır.
            const resize = (area = textarea) => area?.dispatchEvent(new Event('input', { bubbles: true }));
            // Açılır menüler redesign.js'in ([data-r6-ac]); burada yalnız seçimden sonra kapatılır.
            const closeMenu = (menu) => {
                if (!menu || menu.hidden) return;
                menu.hidden = true;
                document.querySelectorAll(`[data-r6-ac="${menu.id}"]`).forEach((button) => button.setAttribute('aria-expanded', 'false'));
            };

            // ---- mesajlar ----
            if (messages) {
                let stick = true;
                const toBottom = () => { messages.scrollTop = messages.scrollHeight; };
                toBottom();
                messages.addEventListener('scroll', () => {
                    stick = messages.scrollHeight - messages.scrollTop - messages.clientHeight < 80;
                }, { passive: true });
                messages.querySelectorAll('img').forEach((img) => {
                    if (!img.complete) img.addEventListener('load', () => { if (stick) toBottom(); }, { once: true });
                });
                window.addEventListener('load', () => { if (stick) toBottom(); });

                // Mesaj menüsü kutunun altına sığmıyorsa yukarı açılır.
                const place = (button) => {
                    const holder = button.closest('.msj-menu');
                    const menu = holder?.querySelector('.menu-k');
                    if (!holder || !menu || !menu.hidden) return;
                    const area = messages.getBoundingClientRect();
                    const rect = button.getBoundingClientRect();
                    const need = menu.children.length * 42 + 24;
                    const below = area.bottom - rect.bottom;
                    holder.classList.toggle('ust-ac', below < need && rect.top - area.top > below);
                };

                messages.addEventListener('click', (event) => {
                    const opener = event.target.closest('.msj-d');
                    if (opener) { place(opener); return; }

                    const quote = event.target.closest('[data-quote-message]');
                    if (quote) {
                        closeMenu(quote.closest('.menu-k'));
                        if (!textarea) return;
                        const text = quote.getAttribute('data-quote-message') || '';
                        textarea.value = text.split('\n').map((line) => '> ' + line).join('\n') + '\n\n';
                        resize();
                        textarea.focus();
                        textarea.setSelectionRange(textarea.value.length, textarea.value.length);
                        return;
                    }

                    const edit = event.target.closest('[data-edit-message]');
                    if (edit) {
                        closeMenu(edit.closest('.menu-k'));
                        const id = edit.dataset.editMessage;
                        const bubble = document.getElementById('mesaj-' + id);
                        const editForm = messages.querySelector(`[data-edit-form="${id}"]`);
                        if (!bubble || !editForm) return;
                        bubble.hidden = true;
                        editForm.hidden = false;
                        const area = editForm.querySelector('textarea');
                        resize(area);
                        area?.focus();
                        area?.setSelectionRange(area.value.length, area.value.length);
                        editForm.scrollIntoView({ block: 'nearest' });
                        return;
                    }

                    const cancel = event.target.closest('[data-cancel-edit]');
                    if (cancel) {
                        const editForm = cancel.closest('[data-edit-form]');
                        editForm.hidden = true;
                        document.getElementById('mesaj-' + editForm.dataset.editForm)?.removeAttribute('hidden');
                        return;
                    }

                    // Dokunmatik ekranda balona dokunmak menüsünü açar (fareyle ⋁ düğmesi üstüne gelince görünür).
                    if (!touch.matches) return;
                    const bubble = event.target.closest('.balon');
                    if (!bubble || event.target.closest('a, button, input, textarea, .menu-k')) return;
                    if (String(window.getSelection?.() || '').trim()) return;
                    const button = bubble.querySelector('.msj-d');
                    if (!button) return;
                    place(button);
                    event.stopPropagation();
                    button.click();
                });

                messages.addEventListener('keydown', (event) => {
                    if (event.key !== 'Escape') return;
                    const editForm = event.target.closest('[data-edit-form]');
                    editForm?.querySelector('[data-cancel-edit]')?.click();
                });

                messages.querySelectorAll('[data-delete-message]').forEach((deleteForm) => {
                    Object.assign(deleteForm.dataset, { confirm: 'Bu mesaj kalıcı olarak silinecek.', confirmTitle: 'Mesaj silinsin mi?', confirmOk: 'Sil', confirmDanger: '' });
                });
            }

            // ---- sohbet menüsü ----
            document.querySelectorAll('[data-mesaja-git]').forEach((link) => link.addEventListener('click', (event) => {
                event.preventDefault();
                closeMenu(link.closest('.menu-k'));
                textarea?.focus();
            }));
            document.querySelectorAll('[data-delete-conversation]').forEach((deleteForm) => {
                Object.assign(deleteForm.dataset, { confirm: 'Bu konuşma mesaj listenden kaldırılacak.', confirmTitle: 'Konuşma kaldırılsın mı?', confirmOk: 'Kaldır', confirmDanger: '' });
            });
            // "Okunmamış olarak işaretle": istek gönderilir, yönlendirme izlenmez (bu sayfayı yeniden açmak konuşmayı yine okundu
            // sayardı); sonra mesaj listesine dönülür, sunucunun durum mesajı orada görünür.
            document.querySelector('[data-okunmadi]')?.addEventListener('submit', async (event) => {
                event.preventDefault();
                const unreadForm = event.currentTarget;
                try {
                    // form.action değil: formdaki "action" alanı o adı gölgeler
                    await fetch(unreadForm.getAttribute('action'), { method: 'POST', body: new FormData(unreadForm), credentials: 'same-origin', redirect: 'manual' });
                } catch (error) { /* bağlantı yoksa da listeye dönülür */ }
                window.location.href = unreadForm.dataset.sonra;
            });

            // ---- yazı kutusu ----
            let showPicker = () => {};
            if (form && textarea) {
                textarea.addEventListener('focus', () => { textarea.dataset.odak = '1'; });
                textarea.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                        event.preventDefault();
                        form.requestSubmit();
                    }
                });
                const updateChips = () => {
                    if (chips) chips.hidden = (!fileChip || fileChip.hidden) && (!gifChip || gifChip.hidden);
                };
                const formatSize = (bytes) => bytes >= 1048576
                    ? (bytes / 1048576).toLocaleString('tr-TR', { maximumFractionDigits: 1 }) + ' MB'
                    : Math.max(1, Math.ceil(bytes / 1024)) + ' KB';

                // dosya eki
                form.querySelectorAll('[data-attachment-kind]').forEach((item) => item.addEventListener('click', () => {
                    closeMenu(item.closest('.menu-k'));
                    if (!fileInput) return;
                    fileInput.accept = item.dataset.attachmentKind === 'media' ? 'image/*,video/*' : '';
                    fileInput.click();
                }));
                fileInput?.addEventListener('change', () => {
                    const file = fileInput.files?.[0];
                    if (fileChip) {
                        fileChip.hidden = !file;
                        if (file) {
                            const big = file.size > MAX_FILE;
                            fileChip.querySelector('[data-ek-ad]').textContent = file.name + ' · ' + formatSize(file.size) + (big ? ' · en çok 10 MB' : '');
                            fileChip.classList.toggle('kirmizi', big);
                        }
                    }
                    updateChips();
                });
                form.querySelector('[data-clear-attachment]')?.addEventListener('click', () => {
                    if (fileInput) fileInput.value = '';
                    if (fileChip) fileChip.hidden = true;
                    updateChips();
                    textarea.focus();
                });

                // emoji ve GIF seçicisi
                const grid = picker?.querySelector('[data-emoji-grid]');
                const gifPanel = picker?.querySelector('[data-gif-panel]');
                const gifTab = picker?.querySelector('[data-picker-tab="gif"]');
                const gifSearch = picker?.querySelector('[data-gif-search]');
                const gifResults = picker?.querySelector('[data-gif-results]');
                showPicker = (open) => {
                    if (!picker) return;
                    picker.hidden = !open;
                    emojiToggle?.setAttribute('aria-expanded', String(open));
                };
                const showGif = (on) => {
                    if (!grid || !gifPanel) return;
                    grid.hidden = on;
                    gifPanel.hidden = !on;
                    gifTab?.classList.toggle('aktif', on);
                    if (on) {
                        picker.querySelectorAll('.ts-sekme[data-b]').forEach((tab) => tab.classList.remove('aktif'));
                        gifSearch?.focus();
                    }
                };
                emojiToggle?.addEventListener('click', (event) => {
                    event.preventDefault();
                    closeMenu(document.getElementById('r6EkMenu'));
                    showPicker(picker.hidden);
                });
                document.addEventListener('click', (event) => {
                    if (picker && !picker.hidden && !event.target.closest('[data-emoji-picker], [data-emoji-toggle]')) showPicker(false);
                });
                picker?.addEventListener('click', (event) => {
                    const emoji = event.target.closest('[data-insert-emoji]');
                    if (emoji) {
                        const used = Boolean(textarea.dataset.odak);
                        const start = used ? textarea.selectionStart : textarea.value.length;
                        const end = used ? textarea.selectionEnd : start;
                        textarea.setRangeText(emoji.dataset.insertEmoji || '', start, end, 'end');
                        textarea.dataset.odak = '1';
                        resize();
                        if (!touch.matches) textarea.focus();
                        return;
                    }
                    if (event.target.closest('[data-picker-tab="gif"]')) { showGif(true); return; }
                    // grup sekmesi: liste görünür, redesign.js de listeyi o gruba kaydırır
                    if (event.target.closest('.ts-sekme[data-b]')) showGif(false);
                });

                let gifTimer = 0;
                let gifTurn = 0;
                const note = (text) => {
                    const p = document.createElement('p');
                    p.className = 'bilgi';
                    p.textContent = text;
                    gifResults?.replaceChildren(p);
                };
                gifSearch?.addEventListener('input', () => {
                    clearTimeout(gifTimer);
                    const query = gifSearch.value.trim();
                    if (query.length < 2) {
                        gifTurn++;
                        note('GIF aramak için en az 2 karakter yazın.');
                        return;
                    }
                    gifTimer = setTimeout(async () => {
                        const turn = ++gifTurn;
                        note('GIF’ler aranıyor…');
                        try {
                            const response = await fetch(@json(route('messenger.gifs.search')) + '?q=' + encodeURIComponent(query), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                            if (turn !== gifTurn) return;
                            if (!response.ok) throw new Error(String(response.status));
                            const data = await response.json();
                            if (turn !== gifTurn) return;
                            const results = Array.isArray(data.results) ? data.results : [];
                            if (!results.length) { note('Sonuç bulunamadı.'); return; }
                            gifResults.replaceChildren(...results.map((gif) => {
                                const button = document.createElement('button');
                                button.type = 'button';
                                button.setAttribute('aria-label', gif.title || 'GIF');
                                const img = document.createElement('img');
                                img.src = gif.preview;
                                img.alt = '';
                                img.loading = 'lazy';
                                button.append(img);
                                button.addEventListener('click', () => {
                                    gifInput.value = gif.url;
                                    const thumb = gifChip?.querySelector('[data-gif-onizleme]');
                                    if (thumb) thumb.src = gif.preview;
                                    if (gifChip) gifChip.hidden = false;
                                    updateChips();
                                    showPicker(false);
                                    textarea.value = '';
                                    resize();
                                });
                                return button;
                            }));
                        } catch (error) {
                            if (turn === gifTurn) note('GIF yüklenemedi. API anahtarını kontrol edin.');
                        }
                    }, 350);
                });
                form.querySelector('[data-clear-gif]')?.addEventListener('click', () => {
                    gifInput.value = '';
                    if (gifChip) gifChip.hidden = true;
                    updateChips();
                    textarea.focus();
                });

                // boş mesaj gönderilmez; 10 MB'tan büyük dosya sunucuya hiç gitmez
                form.addEventListener('submit', (event) => {
                    const file = fileInput?.files?.[0];
                    if (!(textarea.value.trim() || file || gifInput?.value)) {
                        event.preventDefault();
                        textarea.focus();
                        return;
                    }
                    if (file && file.size > MAX_FILE) {
                        event.preventDefault();
                        return;
                    }
                    if (sendButton) sendButton.disabled = true;
                });
                window.addEventListener('pageshow', () => { if (sendButton) sendButton.disabled = false; });
            }

            // ---- kullanıcı bilgisi: geniş ekranda sağ sütun, dar ekranda panel ----
            const showInfo = (open) => {
                if (!info) return;
                info.classList.toggle('acik', open);
                if (open) info.querySelector('[data-close-user-info]')?.focus({ preventScroll: true });
            };
            if (info) {
                document.addEventListener('click', (event) => {
                    const opener = event.target.closest('[data-open-user-info]');
                    if (opener) {
                        if (!narrow.matches) return; // geniş ekranda kart zaten görünür; adına tıklamak profili açar
                        event.preventDefault();
                        closeMenu(opener.closest('.menu-k'));
                        showInfo(true);
                        return;
                    }
                    if (!info.classList.contains('acik')) return;
                    if (event.target.closest('[data-close-user-info]') || event.target === info) showInfo(false);
                });
                narrow.addEventListener?.('change', () => showInfo(false));
                const tabs = info.querySelectorAll('[data-info-tab]');
                tabs.forEach((tab) => tab.addEventListener('click', () => {
                    tabs.forEach((item) => {
                        item.classList.toggle('aktif', item === tab);
                        item.setAttribute('aria-selected', String(item === tab));
                    });
                    info.querySelectorAll('[data-info-panel]').forEach((panel) => { panel.hidden = panel.dataset.infoPanel !== tab.dataset.infoTab; });
                }));
            }

            document.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape') return;
                if (picker && !picker.hidden) {
                    showPicker(false);
                    emojiToggle?.focus();
                }
                if (info?.classList.contains('acik')) showInfo(false);
            });
        })();
    </script>
@endpush
