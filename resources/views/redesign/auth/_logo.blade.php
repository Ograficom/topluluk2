@php
    $r6Settings = \App\Models\SiteSetting::current();
    $r6BrandName = $r6Settings?->brand_name ?? \App\Models\SiteSetting::DEFAULT_BRAND_NAME;
@endphp
<a class="logo-b" href="{{ route('posts.index') }}"><img src="{{ $r6Settings?->brandLogoUrl() ?? asset('assets/img/meta/logo.svg') }}" alt="">{{ $r6BrandName }}</a>
