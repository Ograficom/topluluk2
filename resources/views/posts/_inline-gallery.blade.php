@if (count($urls))
    @php
        $imageSeoDescriptions = $post->imageSeoDescriptions();
        $imageSeoCaptions = $post->imageSeoCaptions();
    @endphp
    <div class="post-inline-gallery" aria-label="Yazı içi görseller">
        @foreach ($urls as $url)
            <figure>
                @if (! auth()->user()?->show_adult_content && in_array($url, $post->adultImageUrls(), true))
                    @include('posts._adult-photo', ['url' => $url, 'post' => $post])
                @else
                <a href="{{ $url }}" data-post-image-group="post-images-{{ $post->id }}" @unless($post->is_adult && ! auth()->user()?->show_adult_content) data-ografi-panorama-candidate="{{ $post->is_panorama ? 'explicit' : 'auto' }}" @endunless aria-label="{{ trim('Görseli büyüt: '.Str::limit((string) $post->galleryImageAltText($url, $imageSeoDescriptions), 90, '…'), ': ') }}{{ count($urls) > 1 ? ' ('.$loop->iteration.'/'.count($urls).')' : '' }}">
                    @php($imageSize = $post->imageDimensions($url))
                    <img src="{{ $url }}" alt="{{ $post->galleryImageAltText($url, $imageSeoDescriptions) }}" @if ($imageSize) width="{{ $imageSize['width'] }}" height="{{ $imageSize['height'] }}" @endif loading="lazy" decoding="async">
                </a>
                @if (filled($imageSeoCaptions[$url] ?? null))
                    <figcaption class="post-image-caption" style="margin-top:6px;color:var(--muted,var(--color-gray,#64748b));font-size:13px;line-height:1.5;overflow-wrap:anywhere">{{ $imageSeoCaptions[$url] }}</figcaption>
                @endif
                @endif
            </figure>
        @endforeach
    </div>
@endif
