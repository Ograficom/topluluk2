@php
    $post = $getRecord();
    $shareable = $post instanceof \App\Models\Post
        && $post->exists && $post->is_published && ! $post->is_spam
        && $post->audience === 'public' && ! $post->is_adult
        && ! $post->advertisement_id && filled($post->slug)
        && (! $post->published_at || $post->published_at->lte(now()));
@endphp

<div data-post-social-share style="display:grid;gap:12px;padding-top:8px">
    <div style="font-weight:600;font-size:14px">Sosyal medyada paylaş</div>

    @if ($shareable)
        @php
            $shareUrl = route('posts.show', ['post' => $post->slug]);
            $shareTitle = trim(strip_tags(html_entity_decode($post->title, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            $shareText = $shareTitle."\n\n".$shareUrl;
            $shareImage = $post->socialPreviewImageUrl();
            $platforms = [
                ['label' => 'Facebook’ta paylaş', 'url' => 'https://www.facebook.com/sharer/sharer.php?'.http_build_query(['u' => $shareUrl], '', '&', PHP_QUERY_RFC3986), 'color' => '#1877f2', 'icon' => 'facebook'],
                ['label' => 'X’te paylaş', 'url' => 'https://twitter.com/intent/tweet?'.http_build_query(['url' => $shareUrl, 'text' => $shareTitle], '', '&', PHP_QUERY_RFC3986), 'color' => '#171717', 'icon' => 'x'],
                ['label' => 'Instagram’da paylaş', 'url' => 'https://www.instagram.com/', 'color' => '#c13584', 'icon' => 'instagram'],
                ['label' => 'Telegram’da paylaş', 'url' => 'https://t.me/share/url?'.http_build_query(['url' => $shareUrl, 'text' => $shareTitle], '', '&', PHP_QUERY_RFC3986), 'color' => '#087fab', 'icon' => 'telegram'],
                ['label' => 'YouTube’da paylaş', 'url' => 'https://www.youtube.com/', 'color' => '#dc2626', 'icon' => 'youtube'],
            ];
        @endphp
        <div style="display:flex;flex-wrap:wrap;gap:8px">
            @foreach ($platforms as $platform)
                <a href="{{ $platform['url'] }}" target="_blank" rel="noopener noreferrer"
                    data-social-platform="{{ $platform['icon'] }}"
                    style="display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:38px;padding:8px 12px;border-radius:8px;background:{{ $platform['color'] }};color:#fff;font-size:13px;font-weight:600;text-decoration:none"
                    @if (in_array($platform['icon'], ['instagram', 'youtube'], true)) title="Paylaşımı platformda elle tamamlayın" @endif>
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor" aria-hidden="true" style="flex:none">
                        @switch($platform['icon'])
                            @case('facebook')
                                <path d="M14 21v-8h3l.5-3H14V8c0-.9.3-1.5 1.6-1.5H18V3.8c-.4-.1-1.5-.3-2.8-.3C12.3 3.5 10 5.2 10 8.2V10H7v3h3v8z"/>
                                @break
                            @case('x')
                                <path d="M4 3h4.5l5 6.8L19.3 3H22l-7.2 8.5L22 21h-4.5l-5.8-7.7L5.2 21H2.5l7.9-9.4L4 3zm3.2 2 11.3 14h.7L7.9 5z"/>
                                @break
                            @case('instagram')
                                <g fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".7"/></g>
                                @break
                            @case('telegram')
                                <path d="M21.5 3.5 2.6 11c-.9.4-.9 1 .2 1.3l4.8 1.5L19 6.7c.5-.3.8-.1.4.3l-9.2 8.3-.4 4.8c.6 0 .9-.3 1.2-.6l2.4-2.3 5 3.7c.9.5 1.5.2 1.7-.8l3-15.5c.2-1-.5-1.5-1.6-1.1z"/>
                                @break
                            @case('youtube')
                                <path d="M21.6 7a3 3 0 0 0-2.1-2.1C17.6 4.4 12 4.4 12 4.4s-5.6 0-7.5.5A3 3 0 0 0 2.4 7 31 31 0 0 0 2 12a31 31 0 0 0 .4 5 3 3 0 0 0 2.1 2.1c1.9.5 7.5.5 7.5.5s5.6 0 7.5-.5a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .4-5 31 31 0 0 0-.4-5zM10 15.5v-7l6 3.5z"/>
                                @break
                        @endswitch
                    </svg>
                    {{ $platform['label'] }}
                </a>
            @endforeach
        </div>
        <div x-data="{ copied: false }" style="display:grid;gap:8px">
            <p style="font-size:12px;opacity:.8">Kaydedilmiş gönderinin bağlantısı paylaşılır. Instagram ve YouTube için metni kopyalayıp paylaşımı açılan platformda kendiniz tamamlayın.</p>
            <textarea x-ref="shareText" readonly rows="2" aria-label="Paylaşım metni" style="width:100%;border:1px solid #8884;border-radius:8px;padding:10px;font-size:13px;background:transparent;color:inherit;resize:vertical">{{ $shareText }}</textarea>
            <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
                <x-filament::button type="button" color="gray" icon="heroicon-o-clipboard"
                    x-on:click="try { await navigator.clipboard.writeText($refs.shareText.value); copied = true } catch (error) { $refs.shareText.focus(); $refs.shareText.select(); copied = document.execCommand('copy') }">
                    Paylaşım metnini kopyala
                </x-filament::button>
                @if ($shareImage)
                    <x-filament::button tag="a" :href="$shareImage" target="_blank" rel="noopener noreferrer" color="gray" icon="heroicon-o-photo">
                        Kapak görselini aç
                    </x-filament::button>
                @endif
                <span x-show="copied" x-cloak role="status" style="font-size:12px">Kopyalandı.</span>
            </div>
        </div>
    @else
        <p style="font-size:13px;opacity:.8">Paylaşım seçenekleri yalnızca yayındaki, herkese açık ve yetişkin içerik olmayan kaydedilmiş gönderilerde kullanılabilir.</p>
    @endif
</div>
