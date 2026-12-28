@php
    $imageSeoDescriptions = $post->imageSeoDescriptions();
    $hasVideo = filled($post->video_path) || filled($post->video_url);
    $videoPoster = ($hideCover ?? false) ? null : $post->coverImageUrl();
    if ($videoPoster && ! auth()->user()?->show_adult_content && in_array($videoPoster, (array) $post->adultImageUrls(), true)) {
        $videoPoster = null;
    }
    $mediaUrls = collect(array_merge(
        (($hideCover ?? false) || $hasVideo) ? [] : array_filter([$post->coverImageUrl()]),
        ($coverOnly ?? false) ? [] : $post->galleryImageUrls(),
    ))->unique()->values();
    $individualAdultUrls = ! auth()->user()?->show_adult_content ? $mediaUrls->intersect($post->adultImageUrls())->values() : collect();
    $mediaUrls = $mediaUrls->diff($individualAdultUrls)->values();
    $mediaGroup = 'post-images-'.$post->id;
    $censored = $post->is_adult && ! auth()->user()?->show_adult_content;
    $videoCensoredKey = 'post-'.$post->id.'-video';
    $imageCensoredKey = 'post-'.$post->id.'-images';
@endphp

@if (filled($post->video_path))
    <div class="post__media post__media-video post-uploaded-video">
        @php($videoSound = ($post->sound_post_id ?? null) ? \App\Support\ReelSound::forPosts(collect([$post]))->get($post->id) : null)
        <video controls playsinline preload="metadata" @if ($videoPoster) poster="{{ $videoPoster }}" @endif @if ($videoSound) data-ses="{{ $videoSound['url'] }}" @endif>
            <source src="{{ asset('storage/'.$post->video_path) }}" type="{{ str_ends_with(strtolower($post->video_path), '.webm') ? 'video/webm' : (str_ends_with(strtolower($post->video_path), '.mov') ? 'video/quicktime' : (str_ends_with(strtolower($post->video_path), '.mkv') ? 'video/x-matroska' : 'video/mp4')) }}">
            Tarayıcınız video oynatmayı desteklemiyor.
        </video>
    </div>
    @if ($videoSound)
        @once<script src="{{ asset('assets/redesign/video-sesi.js') }}?v={{ @filemtime(public_path('assets/redesign/video-sesi.js')) }}" defer></script>@endonce
    @endif
@endif

@if (filled($post->video_url))
    <div
        class="post__media post__media-video is-media-loading"
        data-player-url="{{ $post->video_url }}"
        data-player-script="{{ asset('assets/libs/playerjs/playerjs.js') }}"
        @if ($videoPoster) data-player-poster="{{ $videoPoster }}" @endif
    >
        @if ($censored)
            <div class="post__censored" data-censored="{{ $videoCensoredKey }}">
                <div class="text-center post__censored-content">
                    <span class="post__censored-info">18+ content</span>
                    <button type="button" class="btn btn-white btn-sm" data-censored-toggle="{{ $videoCensoredKey }}">
                        <x-repost-icon name="eye" size="18" />
                        Show
                    </button>
                </div>
            </div>
        @endif
        <div class="post__media-player-slide"></div>
        <div class="post__media-loader" aria-hidden="true">
            <span class="loader"></span>
        </div>
    </div>
@endif

@if ($mediaUrls->count() > 1)
    <div class="post__media f-carousel post__media-paired-carousel post__media-images" data-fancy-carousel data-paired-carousel aria-label="Gönderi görsel galerisi">
        @if ($censored)
            <div class="post__censored" data-censored="{{ $imageCensoredKey }}">
                <div class="text-center post__censored-content">
                    <span class="post__censored-info">18+ content</span>
                    <button type="button" class="btn btn-white btn-sm" data-censored-toggle="{{ $imageCensoredKey }}">
                        <x-repost-icon name="eye" size="18" />
                        Show
                    </button>
                </div>
            </div>
        @endif
        @foreach ($mediaUrls as $mediaUrl)
            <div class="f-carousel__slide">
                <a href="{{ $mediaUrl }}" data-post-image-group="{{ $mediaGroup }}" @unless($censored) data-ografi-panorama-candidate="{{ $post->is_panorama ? 'explicit' : 'auto' }}" @endunless aria-label="{{ trim('Görseli büyüt: '.Str::limit((string) ($censored ? '' : $post->imageAltText($mediaUrl, $imageSeoDescriptions)), 90, '…'), ': ') }}{{ $mediaUrls->count() > 1 ? ' ('.$loop->iteration.'/'.$mediaUrls->count().')' : '' }}">
                    <img src="{{ $mediaUrl }}" alt="{{ $censored ? '' : $post->imageAltText($mediaUrl, $imageSeoDescriptions) }}" class="post__media-image" decoding="async" loading="{{ $loop->first ? 'eager' : 'lazy' }}" draggable="false">
                </a>
            </div>
        @endforeach
        <button class="post__media-nav post__media-nav--prev" type="button" data-carousel-go-prev aria-label="Önceki görsel"><x-repost-icon name="chevron-left" size="18" /></button>
        <button class="post__media-nav post__media-nav--next" type="button" data-carousel-go-next aria-label="Sonraki görsel"><x-repost-icon name="chevron-right" size="18" /></button>
    </div>
@elseif ($mediaUrls->count() === 1)
    <div class="post__media f-carousel post__media-images" data-fancy-carousel>
        @if ($censored)
            <div class="post__censored" data-censored="{{ $imageCensoredKey }}">
                <div class="text-center post__censored-content">
                    <span class="post__censored-info">18+ content</span>
                    <button type="button" class="btn btn-white btn-sm" data-censored-toggle="{{ $imageCensoredKey }}">
                        <x-repost-icon name="eye" size="18" />
                        Show
                    </button>
                </div>
            </div>
        @endif
        @foreach ($mediaUrls as $mediaUrl)
            <div class="f-carousel__slide">
                <a href="{{ $mediaUrl }}" data-src="{{ $mediaUrl }}" data-post-image-group="{{ $mediaGroup }}" @unless($censored) data-ografi-panorama-candidate="{{ $post->is_panorama ? 'explicit' : 'auto' }}" @endunless>
                    <img
                        src="{{ $mediaUrl }}"
                        alt="{{ $censored ? '' : $post->imageAltText($mediaUrl, $imageSeoDescriptions) }}"
                        class="post__media-image"
                        decoding="async"
                        loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                        draggable="false"
                    >
                </a>
            </div>
        @endforeach
        <button class="post__media-nav post__media-nav--prev" type="button" data-carousel-go-prev aria-label="Önceki görsel">
            <x-repost-icon name="chevron-left" size="18" />
        </button>
        <button class="post__media-nav post__media-nav--next" type="button" data-carousel-go-next aria-label="Sonraki görsel">
            <x-repost-icon name="chevron-right" size="18" />
        </button>
    </div>
@elseif ($mediaUrls->isNotEmpty())
    <div class="post__media">
        @if ($censored)
            <div class="post__censored" data-censored="{{ $imageCensoredKey }}">
                <div class="text-center post__censored-content">
                    <span class="post__censored-info">18+ content</span>
                    <button type="button" class="btn btn-white btn-sm" data-censored-toggle="{{ $imageCensoredKey }}">
                        <x-repost-icon name="eye" size="18" />
                        Show
                    </button>
                </div>
            </div>
        @endif
        <a href="{{ $mediaUrls->first() }}" data-post-image-group="{{ $mediaGroup }}" @unless($censored) data-ografi-panorama-candidate="{{ $post->is_panorama ? 'explicit' : 'auto' }}" @endunless>
            <img src="{{ $mediaUrls->first() }}" alt="{{ $censored ? '' : $post->imageAltText($mediaUrls->first(), $imageSeoDescriptions) }}" class="post__media-image" loading="lazy">
        </a>
    </div>
@endif


@foreach ($individualAdultUrls as $url)
    <div style="margin-top:12px">
        @include('posts._adult-photo', ['url' => $url, 'post' => $post])
    </div>
@endforeach
