{{-- Doğrulama rozeti, eski düzendeki gibi: doğrulanmış şirkete sitenin kendi rozeti (public/assets/img/icons/company-verify.svg),
     doğrulanmış kişiye sitenin simge setindeki "verify" (x-repost-icon). Rozeti yoksa hiçbir şey çizilmez.
     Kullanım: <x-redesign.dogrulama :user="$user" /> ya da büyük başlıkta :size="22". --}}
@props(['user' => null, 'size' => 16])
@if ($user?->hasVerifiedCompanyBadge())
    <img {{ $attributes->merge(['class' => 'dogru-r sirket']) }} src="{{ asset('assets/img/icons/company-verify.svg') }}" width="{{ $size }}" height="{{ $size }}" style="width:{{ $size }}px;height:{{ $size }}px" alt="Doğrulanmış şirket" title="Doğrulanmış şirket">
@elseif ($user?->hasVerifiedBadge())
    <span {{ $attributes->merge(['class' => 'dogru-r kisi']) }} style="width:{{ $size }}px;height:{{ $size }}px" role="img" aria-label="Doğrulanmış profil" title="Doğrulanmış profil"><x-repost-icon name="verify" :size="$size" /></span>
@endif
