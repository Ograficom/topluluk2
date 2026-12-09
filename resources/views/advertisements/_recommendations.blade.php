@php
    $recommendationAd = request()->routeIs('posts.show') && !auth()->user()?->isPro()
        ? \App\Support\AdContentSafety::placementCampaigns('recommendations')->first()
        : null;
@endphp
@if ($recommendationAd)
    @include('advertisements._placement-widget', [
        'widgetAd' => $recommendationAd,
        'widgetPlacement' => 'recommendations',
        'widgetId' => 'recommendations-ad',
        'widgetLabel' => 'Öneriler kutusu üstü reklam',
    ])
@endif
