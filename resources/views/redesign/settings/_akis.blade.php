{{-- Ayarlar > Akış: ana sayfanın varsayılan akışı, gizlenen kelimeler ve kanallar, 18+ içerik
     (AccountSettingsController@updateFeed); engellenenlerin listesine bağlantı. --}}
@php
    $r6Politika = old('comment_policy', $user->comment_policy ?? 'everyone');
    $r6Varsayilan = old('feed_default', $user->feed_default ?? 'latest');
    $r6Kelimeler = old('muted_words', implode(', ', \App\Support\FeedFilters::words($user)));
    $r6GizliKanallar = array_map('intval', (array) old('muted_channels', $user->muted_channels ?? []));
    $r6TumKanallar = \App\Support\RedesignData::navigationChannels();
@endphp
@include('settings._durum')
<section class="kart bolum-k ayar-b">
    @include('settings._bas', ['baslik' => 'Akış', 'aciklama' => 'Ana sayfanın nasıl açılacağını ve akışta neleri görmek istemediğini seç.'])
    <form method="POST" action="{{ route('settings.feed.update') }}">
        @csrf
        @method('PATCH')
        <div class="alan">
            <div class="et">Ana sayfa</div>
            <div class="secenekler">
                @foreach (['latest' => ['Yeni', 'En son yayımlanan yazılar önce'], 'popular' => ['Popüler', 'En çok tepki alan yazılar önce'], 'following' => ['Abonelikler', 'Abone olduğun kanallar ve takip ettiğin yazarlar']] as $r6Deger => [$r6Ad, $r6Aciklama])
                    <label class="secenek">
                        <input type="radio" name="feed_default" value="{{ $r6Deger }}" @checked($r6Varsayilan === $r6Deger)>
                        <i class="nokta-r"></i>
                        <span class="g"><b>{{ $r6Ad }}</b><span>{{ $r6Aciklama }}</span></span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="alan">
            <label class="et" for="ayar-kelime">Gizlenen kelimeler<small>isteğe bağlı</small></label>
            <textarea class="girdi" id="ayar-kelime" name="muted_words" rows="3" maxlength="3000" placeholder="Virgülle ayırarak yaz: kripto, burç, maç sonucu">{{ $r6Kelimeler }}</textarea>
            <p class="ipucu">Başlığında ya da özetinde bu kelimelerden biri geçen yazılar Popüler ve Yeni akışlarında görünmez.</p>
        </div>

        @if ($r6TumKanallar->isNotEmpty())
            <div class="alan">
                <div class="et">Gizlenen kanallar<small>isteğe bağlı</small></div>
                <div class="kanal-sec">
                    @foreach ($r6TumKanallar as $r6Kanal)
                        <label class="onay">
                            <input type="checkbox" name="muted_channels[]" value="{{ $r6Kanal->id }}" @checked(in_array($r6Kanal->id, $r6GizliKanallar, true))>
                            <span class="kutucuk"><x-redesign.icon name="check" /></span>
                            <x-redesign.channel-icon :channel="$r6Kanal" /><span class="ad">{{ $r6Kanal->name }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="ipucu">Seçtiğin kanalların yazıları ana sayfada görünmez; kanalın sayfasına gidersen görürsün.</p>
            </div>
        @endif

        <div class="alan">
            <input type="hidden" name="show_adult_content" value="0">
            <label class="anah">
                <div class="g"><b>18+ içeriği göster</b><span>Kısıtlanmış yazılar akışta da görünür</span></div>
                <input type="checkbox" name="show_adult_content" value="1" @checked(old('show_adult_content', $user->show_adult_content))>
                <i class="anahtar"></i>
            </label>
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

<a class="kart ayar-git" href="{{ route('settings.section', 'engellenenler') }}">
    <x-redesign.icon name="user-x" />
    <span class="g"><b>Engellenenler</b><span>{{ $blockedUsers->count() ? $blockedUsers->count().' kişi' : 'Engellediğin kimse yok' }}</span></span>
    <x-redesign.icon name="chevron-right" class="ok" />
</a>
