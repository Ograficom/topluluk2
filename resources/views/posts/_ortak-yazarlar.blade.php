{{-- Düzenleme penceresindeki ortak yazar bölümü (2026-12-08, Enes: "post düzenleme edit pooupuna eklermisin"). Yazının sahibi
     ortak yazarlarını görür (Kabul etti / Bekliyor), kaldırır, yenisini davet eder; sayfa yenilenmez
     (public/assets/redesign/ortak-yazar.js). PostCollaborationController JSON yanıtında bu parçayı yeniden çizer.
     Değişken: $post. Davet kutusunun adı (name) yok: yazının Kaydet düğmesiyle gönderilmez. --}}
@php
    $ortakSahip = $post->user;
    $ortaklar = $post->collaborators()->orderBy('post_collaborators.created_at')->get();
    $ortakSinir = $ortakSahip ? \App\Services\PostCollaboration::limit($ortakSahip) : 0;
    $ortakRolVar = \App\Support\SchemaFeatures::has('post_collaborators', 'role');
@endphp
<div class="ortak-yonetim" data-ortak-yonetim data-ortak-token="{{ csrf_token() }}" data-ortak-davet-url="{{ route('collaborations.invite', $post) }}">
    <div class="ortak-yonetim-bas">
        <span class="repost-source-label">Ortak yazarlar</span>
        <small>{{ $ortaklar->count() }}/{{ $ortakSinir }}</small>
    </div>
    @if ($ortaklar->isNotEmpty())
        <ul class="ortak-yonetim-liste">
            @foreach ($ortaklar as $ortak)
                <li>
                    <x-redesign.avatar :user="$ortak" :size="28" />
                    <span class="ad"><b>{{ $ortak->displayName() }}</b>@if (filled($ortak->username))<small>{{ '@'.$ortak->username }}</small>@endif</span>
                    <span @class(['durum', 'kabul' => $ortak->pivot->accepted_at])>{{ $ortak->pivot->accepted_at ? 'Kabul etti' : 'Bekliyor' }}</span>
                    @if ($ortakRolVar)
                        <select class="ortak-rol" data-ortak-rol="{{ route('collaborations.role', [$post, $ortak->id]) }}" aria-label="{{ $ortak->displayName() }} için rol">
                            <option value="editor" @selected(($ortak->pivot->role ?? 'editor') !== 'katki')>Editör</option>
                            <option value="katki" @selected(($ortak->pivot->role ?? 'editor') === 'katki')>Katkıcı</option>
                        </select>
                    @endif
                    <button type="button" class="ortak-kaldir" data-ortak-kaldir="{{ route('collaborations.remove', [$post, $ortak->id]) }}" aria-label="{{ $ortak->displayName() }}, ortak yazarlardan kaldır" title="Kaldır"><x-redesign.icon name="x" /></button>
                </li>
            @endforeach
        </ul>
    @endif
    @if ($ortaklar->count() < $ortakSinir)
        <div class="ortak-yonetim-davet">
            <input type="text" class="repost-source-input" data-ortak-girdi data-coauthor-suggestions="{{ route('collaborations.suggestions') }}" aria-autocomplete="list" maxlength="300" placeholder="@kullaniciadi" autocomplete="off" autocapitalize="none" spellcheck="false" aria-label="Ortak yazar davet et">
            <button type="button" class="ortak-davet-et" data-ortak-davet><x-redesign.icon name="user-plus" />Davet et</button>
        </div>
    @else
        <small class="repost-source-label">Ortak yazar sınırına ulaştın{{ $ortakSahip?->isPro() ? '' : ', PRO üyelikle en fazla 4 ortak yazar eklenir' }}.</small>
    @endif
    <p class="ortak-yonetim-hata" data-ortak-hata role="alert" hidden></p>
    <small class="repost-source-label">Davet edilen kişi kabul edince yazıda ortak yazar olarak görünür.@if ($ortakRolVar) Editör yazıyı düzenleyebilir, katkıcı yalnız ortak yazar olarak görünür.@endif</small>
</div>
