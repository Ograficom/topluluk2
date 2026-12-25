@extends('layouts.app')

{{--
    Koleksiyon (dtf.ru/collectibles gibi). Veriler CollectionController'dan: owner (sayfası açılan üye; misafirde null),
    isMine, items (katalogdaki her rozet: collectible, owned, count, last, periods), rewards (itibar ayarlarındaki ödül
    rozetleri: badge, owned), ownedCount, totalCount. Rozete basınca profildeki 3D pencere açılır (r6.rozet-3d).
    Üyenin sayfasında yalnızca kazanılan rozetler görünür; misafire katalog gösterilir.
--}}

@section('r6', '1')
@section('title', $owner && ! $isMine ? $owner->displayName().' · Koleksiyon' : 'Koleksiyon')
@section('description', 'Ografi rozet koleksiyonu: ayın yazarları ve yorumcuları, giriş serileri ve sitedeki yıllar.')

@section('content')
    @php
        $r6Disk = \Illuminate\Support\Facades\Storage::disk('public');
        $r6Kazan = $isMine ? 'kazandın' : 'kazandı';
        $r6Ay = fn (string $period): string => \Illuminate\Support\Carbon::createFromFormat('!Y-m', $period)->locale('tr')->isoFormat('MMMM YYYY');
        $r6Gun = fn ($date): string => \Illuminate\Support\Carbon::parse($date)->timezone('Europe/Istanbul')->locale('tr')->isoFormat('D MMMM YYYY');
        // Kartın altındaki kısa satır ve 3D penceredeki açıklamanın sonu.
        $r6Durum = function (array $item) use ($owner, $r6Ay, $r6Gun, $r6Kazan): array {
            $collectible = $item['collectible'];
            if (! $owner || ! $item['owned']) {
                return [$collectible->ruleSummary(), ''];
            }
            if ($item['periods'] !== []) {
                $aylar = collect($item['periods'])->map($r6Ay);

                return [
                    $item['count'] > 1 ? $item['count'].' kez' : $aylar->first(),
                    $item['count'] > 1
                        ? $item['count'].' kez '.$r6Kazan.': '.$aylar->join(', ', ' ve ').'.'
                        : $aylar->first().' sıralamasında '.$r6Kazan.'.',
                ];
            }

            return ['Kazanıldı', $item['last'] ? $r6Gun($item['last']).' tarihinde '.$r6Kazan.'.' : ''];
        };
        $r6BadgeItems = $items->map(fn (array $item) => [
            'name' => $item['collectible']->name,
            'description' => trim(($item['collectible']->description ?? '').' '.$r6Durum($item)[1]),
            'required_points' => null,
            'image' => $item['collectible']->image,
        ])->concat($rewards->map(fn (array $reward) => [
            'name' => $reward['badge']['name'],
            'description' => trim((filled($reward['badge']['description'] ?? null)
                ? $reward['badge']['description']
                : (filled($reward['badge']['required_points'] ?? null)
                    ? 'Bu rozeti kazanmak için '.number_format((int) $reward['badge']['required_points'], 0, ',', '.').' puana ulaşmak gerekir.'
                    : 'Bu rozet puanla kazanılmaz, özel olarak verilir.'))
                .($owner && $reward['owned'] ? ' '.ucfirst($r6Kazan).'.' : '')),
            'required_points' => $reward['badge']['required_points'] ?? null,
            'image' => $reward['badge']['image'] ?? null,
        ]))->values();
    @endphp

    <section class="kart bas-k kol-bas-k">
        @if ($owner && ! $isMine)
            <a href="{{ route('profiles.show', $owner) }}" class="kol-kim" tabindex="-1"><x-redesign.avatar :user="$owner" :size="48" /></a>
        @else
            <span class="ikon-k"><x-redesign.icon name="award" /></span>
        @endif
        <div class="bk-ic">
            @if ($owner && ! $isMine)
                <h1>Koleksiyon</h1>
                <p><a href="{{ route('profiles.show', $owner) }}">{{ $owner->displayName() }}</a> · {{ $ownedCount }} rozet</p>
            @elseif ($owner)
                <h1>Koleksiyon</h1>
                <p>{{ $ownedCount > 0 ? $ownedCount.' rozet kazandın.' : 'Henüz rozetin yok.' }}</p>
            @else
                <h1>Koleksiyon</h1>
                <p>Ayın yazarları ve yorumcuları, giriş serileri ve sitedeki yıllar.</p>
            @endif
        </div>
        @if ($owner)
            <span class="cip-d yesil" title="Kazanılan rozetler">{{ $ownedCount }} / {{ $totalCount }}</span>
        @else
            <a class="gri" href="{{ route('login') }}"><x-redesign.icon name="log-in" />Giriş yap</a>
        @endif
    </section>

    <section class="kart koleksiyon" aria-label="Rozetler">
        @if ($items->isNotEmpty())
            <h2>Başarılar</h2>
            <div class="kol-iz">
                @foreach ($items as $item)
                    @php([$r6Satir] = $r6Durum($item))
                    <button type="button" @class(['kol-o', 'soluk' => $owner && ! $item['owned']]) data-r6-badge-index="{{ $loop->index }}" aria-haspopup="dialog">
                        <span class="kol-g">
                            @if ($item['collectible']->imageUrl())
                                <img src="{{ $item['collectible']->imageUrl() }}" alt="" loading="lazy" width="112" height="112">
                            @else
                                <x-redesign.icon name="award" />
                            @endif
                        </span>
                        <b>{{ $item['collectible']->name }}</b>
                        <small>{{ $r6Satir }}</small>
                    </button>
                @endforeach
            </div>
        @endif

        @if ($rewards->isNotEmpty())
            <h2>Ödül rozetleri</h2>
            <div class="kol-iz">
                @foreach ($rewards as $reward)
                    <button type="button" @class(['kol-o', 'soluk' => $owner && ! $reward['owned']]) data-r6-badge-index="{{ $items->count() + $loop->index }}" aria-haspopup="dialog">
                        <span class="kol-g">
                            @if (filled($reward['badge']['image'] ?? null))
                                <img src="{{ $r6Disk->url($reward['badge']['image']) }}" alt="" loading="lazy" width="112" height="112">
                            @else
                                <x-redesign.icon name="award" />
                            @endif
                        </span>
                        <b>{{ $reward['badge']['name'] }}</b>
                        <small>{{ $owner && $reward['owned'] ? 'Kazanıldı' : (filled($reward['badge']['required_points'] ?? null) ? number_format((int) $reward['badge']['required_points'], 0, ',', '.').' puan' : 'Özel rozet') }}</small>
                    </button>
                @endforeach
            </div>
        @endif

        @if ($items->isEmpty() && $rewards->isEmpty())
            @include('r6.bos', ['ikon' => 'award', 'baslik' => 'Koleksiyon henüz boş', 'aciklama' => $owner ? 'Kazanılan rozetler burada görünecek.' : 'Yeni rozetler eklendiğinde burada görünecek.'])
        @endif
    </section>

    @if ($r6BadgeItems->isNotEmpty())
        @include('r6.rozet-3d', ['r6BadgeItems' => $r6BadgeItems])
    @endif
@endsection
