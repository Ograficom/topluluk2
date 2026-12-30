@extends('layouts.app')

@section('r6', '1')
@section('title', $activeFolder ? $activeFolder->name.' — Favorilerim' : 'Favorilerim')
@section('robots', 'noindex,nofollow')

@section('content')
    @php(\App\Support\ViewerState::prime($posts->pluck('id')))
    {{-- Klasörler: Tümü, kullanıcının klasörleri, yeni klasör; seçili klasörün ayarları (ad, paylaşım, silme). --}}
    <section class="kart r6-klasorler" aria-label="Favori klasörleri" data-r6-folder-skeleton>
        <nav class="r6-klasor-cipler" aria-label="Klasörler">
            <a href="{{ route('favorites.index') }}" @class(['r6-klasor-cip', 'aktif' => ! $activeFolder]) @if (! $activeFolder) aria-current="page" @endif><x-redesign.icon name="bookmark" />Tümü<span>{{ number_format($totalBookmarks ?? 0, 0, ',', '.') }}</span></a>
            @foreach ($folders as $folder)
                <a href="{{ route('favorites.index', ['klasor' => $folder->slug]) }}" @class(['r6-klasor-cip', 'aktif' => $activeFolder?->is($folder)]) @if ($activeFolder?->is($folder)) aria-current="page" @endif>
                    <x-redesign.icon :name="$folder->is_public ? 'globe' : 'folder'" />{{ $folder->name }}<span>{{ number_format($folder->posts_count + (int) ($reelCounts[$folder->id] ?? 0), 0, ',', '.') }}</span>
                </a>
            @endforeach
            @if (\App\Models\BookmarkFolder::limitFor(auth()->user()) === null || $folders->count() < \App\Models\BookmarkFolder::MAX_PER_USER)
                <details class="r6-klasor-yeni">
                    <summary class="r6-klasor-cip yeni"><x-redesign.icon name="folder-plus" />Yeni klasör</summary>
                    <form method="POST" action="{{ route('favorites.folders.store') }}" class="r6-klasor-form">
                        @csrf
                        <input type="text" name="name" maxlength="60" required placeholder="Klasör adı (örn. Okunacaklar)" aria-label="Klasör adı" autocomplete="off">
                        <button type="submit" class="mavi">Oluştur</button>
                    </form>
                </details>
            @endif
        </nav>
        @error('folder')<p class="r6-klasor-hata" role="alert">{{ $message }}</p>@enderror

        @if ($activeFolder)
            <div class="r6-klasor-ayar">
                <div class="r6-klasor-bilgi">
                    <b>{{ $activeFolder->name }}</b>
                    <span>{{ $activeFolder->is_public ? 'Herkese açık: bağlantıyı bilen herkes görebilir.' : 'Gizli: yalnız sen görebilirsin.' }}</span>
                </div>
                <div class="r6-klasor-dugmeler">
                    @if ($activeFolder->is_public)
                        <button type="button" class="gri" data-r6-kopyala="{{ $activeFolder->publicUrl() }}"><x-redesign.icon name="link" /><span>Bağlantıyı kopyala</span></button>
                    @endif
                    <form method="POST" action="{{ route('favorites.folders.update', $activeFolder) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_public" value="{{ $activeFolder->is_public ? 0 : 1 }}">
                        <button type="submit" class="gri"><x-redesign.icon :name="$activeFolder->is_public ? 'lock' : 'globe'" /><span>{{ $activeFolder->is_public ? 'Gizli yap' : 'Herkese açık yap' }}</span></button>
                    </form>
                    <details class="r6-klasor-duzenle">
                        <summary class="yuv" aria-label="Klasörü düzenle" title="Klasörü düzenle"><x-redesign.icon name="pencil" /></summary>
                        <div class="r6-klasor-pop">
                            <form method="POST" action="{{ route('favorites.folders.update', $activeFolder) }}" class="r6-klasor-form">
                                @csrf
                                @method('PATCH')
                                <input type="text" name="name" maxlength="60" required value="{{ $activeFolder->name }}" aria-label="Klasör adı">
                                <button type="submit" class="mavi">Kaydet</button>
                            </form>
                            <form method="POST" action="{{ route('favorites.folders.destroy', $activeFolder) }}" data-r6-onay="&quot;{{ $activeFolder->name }}&quot; klasörü silinsin mi? İçindeki yazılar favorilerinde kalır." data-confirm-title="Klasör silinsin mi?" data-confirm-ok="Sil" data-confirm-danger>
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="r6-klasor-sil"><x-redesign.icon name="trash-2" />Klasörü sil</button>
                            </form>
                        </div>
                    </details>
                </div>
            </div>
        @endif
    </section>

    @if (($savedReels ?? collect())->isNotEmpty())
        @include('reels._kaydedilenler')
    @endif

    @forelse ($posts as $post)
        <div class="r6-favori" data-r6-favori>
            @if ($folders->isNotEmpty())
                <form class="r6-klasor-tasi" method="POST" action="{{ route('posts.bookmarks.folder', $post) }}" data-r6-klasor-tasi data-r6-aktif-klasor="{{ $activeFolder?->id }}">
                    @csrf
                    @php($r6Secili = (int) ($postFolders[$post->id] ?? 0))
                    <b class="r6-klasor-adi"><x-redesign.icon name="folder" /><span data-r6-klasor-adi>{{ $folders->firstWhere('id', $r6Secili)?->name ?? 'Klasörsüz' }}</span></b>
                    <button type="button" class="r6-klasor-sec" data-r6-ac="r6-klasor-{{ $post->id }}" aria-expanded="false" aria-haspopup="menu" aria-controls="r6-klasor-{{ $post->id }}" aria-label="{{ $post->title }} yazısını klasöre taşı"><span>Klasöre taşı</span><x-redesign.icon name="chevron-down" class="ok" /></button>
                    <div class="menu-k" id="r6-klasor-{{ $post->id }}" role="menu" hidden>
                        <button type="submit" name="folder" value="" role="menuitemradio" aria-checked="{{ $r6Secili ? 'false' : 'true' }}"><x-redesign.icon name="bookmark" /><span>Klasörsüz</span><x-redesign.icon name="check" class="sec-i" /></button>
                        @foreach ($folders as $folder)
                            <button type="submit" name="folder" value="{{ $folder->id }}" role="menuitemradio" aria-checked="{{ $r6Secili === (int) $folder->id ? 'true' : 'false' }}"><x-redesign.icon :name="$folder->is_public ? 'globe' : 'folder'" /><span>{{ $folder->name }}</span><x-redesign.icon name="check" class="sec-i" /></button>
                        @endforeach
                    </div>
                </form>
            @endif
            @include('posts._card', ['post' => $post])
        </div>
        @if ((($posts instanceof \Illuminate\Pagination\AbstractPaginator ? ($posts->firstItem() ?? 1) - 1 : 0) + $loop->iteration) % 4 === 0)
            @include('partials.shop-featured-feed')
        @endif
    @empty
        @if (($savedReels ?? collect())->isEmpty())
        <section class="kart bos">
            <img src="{{ asset('assets/redesign/empty-bookmarks.svg') }}?v=2" alt="" width="64" height="64" decoding="async" draggable="false" aria-hidden="true" style="display:block;width:64px;height:64px;max-width:100%;object-fit:contain;flex-shrink:0;margin:0 auto 4px;">
            @if ($activeFolder)
                <b>Bu klasör boş</b>
                <p>Favorilerindeki yazıların üstündeki "Klasör" seçimiyle bu klasöre taşıyabilirsin.</p>
                <a class="mavi" href="{{ route('favorites.index') }}">Tüm favoriler</a>
            @else
                <b>Henüz kayıtlı yazı yok</b>
                <p>Yazıların altındaki yer imi simgesiyle favorilerine ekleyebilirsin.</p>
                <a class="mavi" href="{{ route('posts.index') }}">Yazıları keşfet</a>
            @endif
        </section>
        @endif
    @endforelse
    @include('layouts._pagination', ['paginator' => $posts])
@endsection
