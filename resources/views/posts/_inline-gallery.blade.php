@if (count($urls))
    @php $imageSeoDescriptions = $post->imageSeoDescriptions(); @endphp
    <div class="post-inline-gallery" aria-label="Yazı içi görseller">
        @foreach ($urls as $url)
            <figure>
                @if (! auth()->user()?->show_adult_content && in_array($url, $post->adultImageUrls(), true))
                    @include('posts._adult-photo', ['url' => $url, 'post' => $post])
                @else
                <a href="{{ $url }}" data-fancybox="post-images-{{ $post->id }}" @unless($post->is_adult && ! auth()->user()?->show_adult_content) data-ografi-panorama-candidate="{{ $post->is_panorama ? 'explicit' : 'auto' }}" @endunless aria-label="Görseli büyüt">
                    <img src="{{ $url }}" alt="{{ $post->imageAltText($url, $imageSeoDescriptions) }}" loading="lazy" decoding="async">
                </a>
                @endif
            </figure>
        @endforeach
    </div>
@endif
