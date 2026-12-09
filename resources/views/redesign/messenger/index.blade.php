@extends('layouts.app')

{{--
    Mesajlar (yeni tasarım): konuşma listesi. Veriler CommunityController@messenger'dan gelir: conversations (karşıdaki kişi,
    son mesaj, okunmamış sayısı; 20'şer), messageUsageCount, messageUsagePercent.
    "Kişi ya da mesaj ara" ve "Sadece okunmamışlar" bu sayfadaki konuşmaları tarayıcıda süzer. Satırın ⋯ menüsü (fareyle
    üstüne gelince ya da klavyeyle) eski sayfadaki formların aynısı: messenger.conversations.action, action = read | unread | delete.
    Dokunmatik ekranda satırda menü yok: sohbeti açmak okundu sayar; "Okunmamış olarak işaretle" ve "Konuşmayı sil" sohbetin ⋮ menüsünde.
--}}

@section('r6', '1')
@section('r6-fab-yok', '1')
@section('title', 'Mesajlar')

@section('content')
    @php
        $r6Ben = auth()->user();
        // Saatler: kullanıcının seçtiği saat dilimi (Ayarlar), seçmemişse Türkiye saati (sitenin öteki saatleri gibi).
        $r6Tz = filled($r6Ben?->timezone) && $r6Ben->timezone !== 'UTC' && in_array($r6Ben->timezone, timezone_identifiers_list(), true)
            ? $r6Ben->timezone
            : 'Europe/Istanbul';
        $r6Simdi = now($r6Tz);
        $r6Gunler = ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'];
        $r6Aylar = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
        $r6Zaman = function ($t) use ($r6Tz, $r6Simdi, $r6Gunler, $r6Aylar): string {
            $t = $t->copy()->timezone($r6Tz);
            if ($t->isSameDay($r6Simdi)) {
                return $t->format('H:i');
            }
            if ($t->isSameDay($r6Simdi->copy()->subDay())) {
                return 'Dün';
            }
            if ($t->greaterThanOrEqualTo($r6Simdi->copy()->subDays(6)->startOfDay())) {
                return $r6Gunler[$t->dayOfWeek];
            }

            return $t->year === $r6Simdi->year ? $t->day.' '.$r6Aylar[$t->month - 1] : $t->format('d.m.Y');
        };
        // Son mesajın önizlemesi: alıntı satırları ("> ") atlanır; yazısız mesajda dosya ya da GIF söylenir.
        $r6Onizleme = function ($m): string {
            if (! $m) {
                return 'Henüz mesaj gönderilmedi';
            }
            if (filled($m->body)) {
                $satirlar = preg_split('/\R/u', (string) $m->body);
                $yanit = array_filter($satirlar, fn ($s) => ! str_starts_with(ltrim($s), '>'));
                $metin = trim(implode(' ', $yanit !== [] ? $yanit : array_map(fn ($s) => ltrim(ltrim($s), '> '), $satirlar)));

                return \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $metin), 110);
            }
            if ($m->attachment_path) {
                $tur = (string) $m->attachment_mime;

                return str_starts_with($tur, 'image/') ? 'Fotoğraf' : (str_starts_with($tur, 'video/') ? 'Video' : ($m->attachment_name ?: 'Dosya'));
            }

            return filled($m->gif_url) ? 'GIF' : 'Henüz mesaj gönderilmedi';
        };
    @endphp

    <section class="kart mesaj-liste" data-konusma-liste>
        <div class="sayfa-bas">
            <h1>Mesajlar</h1>
            <a class="mavi" href="{{ route('members.index') }}"><x-redesign.icon name="square-pen" />Yeni mesaj</a>
        </div>
        <label class="ara-k">
            <x-redesign.icon name="search" />
            <input type="search" placeholder="Kişi ya da mesaj ara" aria-label="Kişi ya da mesaj ara" autocomplete="off" data-mesaj-ara>
        </label>
        <div class="suz-s">
            <span>Özel mesajlar</span>
            <label class="anah">
                <span class="g"><b>Sadece okunmamışlar</b></span>
                <input type="checkbox" role="switch" aria-label="Sadece okunmamış mesajları göster" data-pm-unread-filter>
                <i class="anahtar"></i>
            </label>
        </div>

        @if ($conversations->isNotEmpty())
            <div class="kon-liste">
                @foreach ($conversations as $conversation)
                    @php
                        $person = $conversation->participants->first();
                        $last = $conversation->latestMessage;
                        $unread = (int) $conversation->unread_count;
                        $own = $last && (int) $last->user_id === (int) $r6Ben->id;
                        $menuId = 'r6Kon'.$conversation->id;
                    @endphp
                    <div @class(['konusma', 'okunmamis' => $unread > 0]) data-konusma data-pm-id="{{ $conversation->id }}" data-kullanici="{{ $person?->publicUsername() }}">
                        <a class="kon-ac" href="{{ route('messenger.show', $conversation) }}">
                            <span class="avk">
                                <x-redesign.avatar :user="$person" :size="48" :name="$person ? null : 'OgraFi üyesi'" />
                                @if ($person?->isOnline())<i class="cevrim" title="Çevrimiçi"></i>@endif
                            </span>
                            <div class="g">
                                <div class="s1">
                                    <b>{{ $person?->displayName() ?? 'OgraFi üyesi' }}</b>
                                    @if ($last)
                                        <time datetime="{{ $last->created_at->toAtomString() }}" title="{{ $last->created_at->copy()->timezone($r6Tz)->format('d.m.Y, H:i') }}">{{ $r6Zaman($last->created_at) }}</time>
                                    @endif
                                </div>
                                <div class="s2">
                                    <p>@if ($own)Sen: @endif{{ $r6Onizleme($last) }}</p>
                                    @if ($unread > 0)
                                        <span class="say-r">{{ $unread > 99 ? '99+' : $unread }}<span class="sr"> okunmamış mesaj</span></span>
                                    @endif
                                </div>
                            </div>
                        </a>
                        <span class="acilir sag-ac kon-menu">
                            <button type="button" class="idug" data-r6-ac="{{ $menuId }}" aria-expanded="false" aria-haspopup="menu" aria-controls="{{ $menuId }}" aria-label="{{ $person?->displayName() ?? 'OgraFi üyesi' }}: konuşma seçenekleri"><x-redesign.icon name="ellipsis" /></button>
                            <span class="menu-k" id="{{ $menuId }}" role="menu" hidden>
                                <form action="{{ route('messenger.conversations.action', $conversation) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="action" value="{{ $unread > 0 ? 'read' : 'unread' }}">
                                    <button type="submit" role="menuitem"><x-redesign.icon :name="$unread > 0 ? 'mail-open' : 'mail'" />{{ $unread > 0 ? 'Okundu olarak işaretle' : 'Okunmamış olarak işaretle' }}</button>
                                </form>
                                <form action="{{ route('messenger.conversations.action', $conversation) }}" method="POST" data-delete-conversation>
                                    @csrf
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" role="menuitem" class="kirmizi"><x-redesign.icon name="trash-2" />Konuşmayı sil</button>
                                </form>
                            </span>
                        </span>
                    </div>
                @endforeach
            </div>
            <div class="bos kon-bos" data-pm-empty hidden>
                <x-redesign.icon name="check-check" />
                <b>Okunmamış mesaj yok</b>
                <p>Bu sayfadaki bütün konuşmaları okumuşsun.</p>
            </div>
            <div class="bos kon-bos" data-ara-bos hidden>
                <x-redesign.icon name="search-x" />
                <b>Sonuç bulunamadı</b>
                <p>Bu sayfadaki konuşmalarda eşleşen kişi ya da mesaj yok.</p>
            </div>
        @else
            <div class="bos kon-bos">
                <img src="{{ asset('assets/redesign/empty-conversations.svg') }}?v=1" alt="" width="96" height="96" decoding="async" draggable="false" aria-hidden="true" style="display:block;width:96px;height:96px;max-width:100%;object-fit:contain;flex-shrink:0;margin:0 auto 4px;">
                <b>Henüz konuşman yok</b>
                <p>Bir üyenin profilinden ona mesaj gönderebilirsin.</p>
                <a class="mavi" href="{{ route('members.index') }}">Üyeleri keşfet</a>
            </div>
        @endif

        @if (auth()->user()->isPro())
                <div class="kullanim"><span>Mesaj kullanımı</span><b>Sınırsız · Pro</b></div>
            @else
                <div class="kullanim">
            <span>Günlük mesaj kullanımı</span>
            <span class="cubuk" role="progressbar" aria-label="Mesaj kullanım oranı" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $messageUsagePercent }}"><i style="width:{{ $messageUsagePercent }}%"></i></span>
            <b>{{ $messageUsageCount }} / 50 mesaj</b>
        </div>
            @endif
    </section>
    @include('layouts._pagination', ['paginator' => $conversations])
@endsection

@push('scripts')
    <script>
        (() => {
            document.querySelectorAll('[data-delete-conversation]').forEach((form) => {
                form.addEventListener('submit', (event) => {
                    if (!window.confirm('Bu konuşmayı mesaj listenden kaldırmak istiyor musun?')) event.preventDefault();
                });
            });

            // Arama ve "Sadece okunmamışlar": bu sayfadaki satırlar süzülür.
            const box = document.querySelector('[data-konusma-liste]');
            const rows = Array.from(box?.querySelectorAll('[data-konusma]') || []);
            if (!rows.length) return;
            const filter = box.querySelector('[data-pm-unread-filter]');
            const search = box.querySelector('[data-mesaj-ara]');
            const emptyUnread = box.querySelector('[data-pm-empty]');
            const emptySearch = box.querySelector('[data-ara-bos]');
            const fold = (text) => String(text || '').toLocaleLowerCase('tr-TR').normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/ı/g, 'i');
            const texts = new Map(rows.map((row) => [row, fold([
                row.querySelector('.s1 b')?.textContent,
                row.dataset.kullanici,
                row.querySelector('.s2 p')?.textContent,
            ].join(' '))]));

            const apply = () => {
                const query = fold(search?.value.trim());
                let visible = 0;
                rows.forEach((row) => {
                    const show = (!filter?.checked || row.classList.contains('okunmamis')) && (!query || texts.get(row).includes(query));
                    row.hidden = !show;
                    row.classList.toggle('ilk', show && visible === 0);
                    if (show) visible++;
                });
                if (emptySearch) emptySearch.hidden = !(query && visible === 0);
                if (emptyUnread) emptyUnread.hidden = !(!query && filter?.checked && visible === 0);
            };
            filter?.addEventListener('change', apply);
            search?.addEventListener('input', apply);
            apply();
        })();
    </script>
@endpush
