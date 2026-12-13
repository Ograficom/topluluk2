<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Post;
use App\Models\RssSetting;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use App\Support\EditorInlineHtml;
use App\Support\RssTextCleaner;

class RssFeedService
{
    public function xml(string $type = 'all', ?string $slug = null): string
    {
        abort_unless(in_array($type, ['all', 'latest', 'author', 'channel', 'tag'], true), 404);

        $settings = RssSetting::current();
        abort_unless($settings->enabled && $this->typeEnabled($settings, $type), 404);

        $entity = null;
        $query = Post::query()
            ->published()->where('posts.audience', 'public')->whereNull('advertisement_id')
            ->where('is_adult', false)
            ->whereNotNull('slug')
            ->with(['user', 'channel', 'tagRecords'])
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')->orderByDesc('id');

        $title = 'OgraFi';
        $description = 'OgraFi üzerinde yayınlanan yazılar.';

        if ($type === 'author') {
            $entity = User::query()->where('username', $slug)->firstOrFail();
            $query->where('user_id', $entity->getKey());
            $title = $entity->displayName().' - OgraFi';
            $description = $entity->bio ?: $entity->displayName().' tarafından yayınlanan yazılar.';
        } elseif ($type === 'channel') {
            $entity = Channel::query()->active()->where('slug', $slug)->firstOrFail();
            $query->where('channel_id', $entity->getKey());
            $title = $entity->name.' - OgraFi';
            $description = $entity->description ?: $entity->name.' kanalındaki yazılar.';
        } elseif ($type === 'tag') {
            $entity = Tag::query()->where('slug', $slug)->firstOrFail();
            $query->whereHas('tagRecords', fn (Builder $tags) => $tags->where('tags.id', $entity->getKey()));
            $title = '#'.$entity->name.' - OgraFi';
            $description = '#'.$entity->name.' etiketiyle yayınlanan yazılar.';
        } elseif ($type === 'latest') {
            $title = 'OgraFi - Son yazılar';
            $description = 'OgraFi üzerinde yayınlanan en yeni yazılar.';
        }

        // Fingerprint the actual feed membership and content, not unrelated post timestamps.
        // Deletions, same-second edits, tags and image path changes produce new XML immediately.
        $items = $query->limit(max(1, min(100, (int) $settings->item_limit)))->get();
        $version = $items->map(fn (Post $post) => [
            $post->only(['id', 'slug', 'title', 'body', 'excerpt', 'cover_image', 'media', 'published_at', 'created_at', 'tags']),
            $post->user?->displayName(), $post->channel?->name, $post->tagRecords->pluck('name')->all(),
        ])->all();
        $useLaminas = class_exists(\Laminas\Feed\Writer\Feed::class);
        $cacheKey = 'ografi.rss.v7.'.hash('sha256', serialize([
            $useLaminas, $this->feedUrl($type, $slug),
            $type, $slug, $title, $description, $settings->content_mode, $settings->item_limit, $version,
        ]));

        return Cache::remember(
            $cacheKey,
            now()->addMinutes(max(1, min(1440, (int) $settings->cache_minutes))),
            function () use ($items, $settings, $title, $description, $type, $slug, $useLaminas): string {
                $structuredItems = [];
                $selfUrl = $this->feedUrl($type, $slug);
                $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
                $xml .= '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:media="http://search.yahoo.com/mrss/"><channel>'."\n";
                $xml .= $this->element('title', $title);
                $siteUrl = match ($type) {
                    'author' => url('/@'.rawurlencode((string) $slug)),
                    'channel' => url('/channels/'.rawurlencode((string) $slug)),
                    'tag' => url('/tags/'.rawurlencode((string) $slug)),
                    default => url('/'),
                };
                $xml .= $this->element('link', $siteUrl);
                $xml .= $this->element('description', $description);
                $xml .= $this->element('language', 'tr-TR');
                $lastBuild = $items->map(fn (Post $post) => $post->updated_at ?: $post->published_at ?: $post->created_at)->filter()->max();
                if ($lastBuild) $xml .= $this->element('lastBuildDate', $lastBuild->toRssString());
                $xml .= $this->element('atom:link', '', [
                    'href' => $selfUrl,
                    'rel' => 'self',
                    'type' => 'application/rss+xml',
                ], true);

                foreach ($items as $post) {
                    $link = route('posts.show', ['post' => $post->slug]);
                    $gallery = $post->galleryImageMap();
                    $cover = $post->coverImageUrl();
                    $adultUrls = [];
                    $alt = [];
                    $captions = [];
                    $data = json_decode((string) $post->body, true);
                    foreach (is_array($data['blocks'] ?? null) ? $data['blocks'] : [] as $block) {
                        if (! is_array($block) || ($block['type'] ?? '') !== 'postImage') continue;
                        $path = data_get($block, 'data.path');
                        if (! is_string($path) || ! isset($gallery[$path])) continue;
                        $url = $gallery[$path];
                        if (data_get($block, 'data.isAdult') === true) $adultUrls[] = $url;
                        $imageDescription = data_get($block, 'data.alt');
                        $caption = data_get($block, 'data.caption');
                        if (is_string($imageDescription) && ($imageDescription = Post::normalizeImageAlt($imageDescription)) !== '') $alt[$url] = $imageDescription;
                        if (is_string($caption) && ($caption = Post::normalizeImageAlt($caption)) !== '') $captions[$url] = $caption;
                    }
                    $gallery = array_diff($gallery, $adultUrls);
                    if (in_array($cover, $adultUrls, true)) $cover = null;
                    if ($cover) {
                        if (($value = $post->coverSeoValue('alt')) !== '') $alt[$cover] = $value;
                        if (($value = $post->coverSeoValue('caption')) !== '') $captions[$cover] = $value;
                    }
                    $images = array_values(array_unique(array_filter([$cover, ...array_values($gallery)])));
                    $fullContent = $settings->content_mode === 'full'
                        ? $this->articleHtml($post, $gallery, $cover, $alt, $captions)
                        : '';
                    $excerpt = RssTextCleaner::toPlainText((string) $post->excerpt);
                    // Older excerpts may already be cut mid-word. Recover the original
                    // text when the excerpt is an unfinished prefix of the article.
                    if ($excerpt === '' || ! preg_match('/[.!?]["\x27”’»)\]]*$/u', $excerpt)) {
                        $bodyText = RssTextCleaner::toPlainText($this->articleHtml($post, [], null, [], []));
                        $prefix = rtrim($excerpt, " \t\n\r.");
                        $prefix = preg_replace('/…$/u', '', $prefix) ?? $prefix;
                        if ($excerpt === '' || ($prefix !== '' && str_starts_with($bodyText, $prefix))) {
                            $excerpt = $bodyText ?: $excerpt;
                        }
                    }
                    $summary = RssTextCleaner::descriptionHtml(RssTextCleaner::summarize($excerpt));
                    $itemTitle = RssTextCleaner::toPlainText((string) $post->title) ?: 'OgraFi';
                    $author = RssTextCleaner::toPlainText($post->user?->displayName()) ?: 'OgraFi';
                    $categories = RssTextCleaner::categories(
                        $post->channel?->name,
                        $post->tagRecords->pluck('name')->all() ?: ($post->tags ?? []),
                    );

                    if ($useLaminas) {
                        $structuredItems[] = [
                            'title' => $itemTitle,
                            'link' => $link,
                            'description' => $summary,
                            'content' => $fullContent,
                            'author' => $author,
                            'published' => ($post->published_at ?: $post->created_at)?->getTimestamp() ?? 1,
                            'categories' => $categories,
                            'media' => array_map(fn (string $image) => [
                                'url' => $image,
                                'alt' => $post->imageAltText($image, $alt),
                                'caption' => $captions[$image] ?? '',
                            ], $images),
                        ];
                    }

                    $xml .= "<item>\n";
                    $xml .= $this->element('title', $itemTitle);
                    $xml .= $this->element('link', $link);
                    $xml .= $this->element('guid', $link, ['isPermaLink' => 'true']);
                    $xml .= $this->cdataElement('description', $summary);
                    if ($fullContent !== '') {
                        $xml .= $this->cdataElement('content:encoded', $fullContent);
                    }
                    if ($images !== []) {
                        $xml .= $this->element('media:thumbnail', '', ['url' => $images[0]], true);
                    }
                    foreach ($images as $image) {
                        $xml .= '<media:content url="'.e($image).'" medium="image">'."\n";
                        $xml .= $this->element('media:title', $post->imageAltText($image, $alt), ['type' => 'plain']);
                        if (filled($captions[$image] ?? null)) {
                            $xml .= $this->element('media:description', $captions[$image], ['type' => 'plain']);
                        }
                        $xml .= "</media:content>\n";
                    }
                    $xml .= $this->element('dc:creator', $author);
                    $publishedAt = $post->published_at ?: $post->created_at;
                    if ($publishedAt) {
                        $xml .= $this->element('pubDate', $publishedAt->toRssString());
                    }
                    foreach ($categories as $category) {
                        $xml .= $this->element('category', $category);
                    }
                    $xml .= "</item>\n";
                }

                if ($useLaminas) {
                    try {
                        return app(LaminasRssWriter::class)->render(
                            $title, $description, $siteUrl, $selfUrl,
                            $lastBuild?->getTimestamp() ?? $settings->created_at?->getTimestamp() ?? 1,
                            $structuredItems,
                        );
                    } catch (\Throwable $exception) {
                        // Preserve subscriptions during dependency or writer failures.
                        logger()->warning('Laminas RSS writer failed; using compatible legacy renderer.', [
                            'exception_type' => get_class($exception),
                            'source_file' => basename($exception->getFile()),
                            'source_line' => $exception->getLine(),
                        ]);
                    }
                }

                return $xml."</channel></rss>";
            },
        );
    }

    public function invalidate(): void
    {
        // Cache keys are versioned from settings and actual selected feed content.
        // Old entries expire naturally; no broad Cache::flush() is needed.
    }

    private function articleHtml(Post $post, array $gallery, ?string $cover, array $alt, array $captions): string
    {
        $html = '';
        $shown = [];
        $imageHtml = function (?string $url) use ($post, $alt, $captions, &$shown): string {
            if (! $url || isset($shown[$url])) return '';
            $shown[$url] = true;
            return '<figure><img src="'.e($url).'" alt="'.e($post->imageAltText($url, $alt)).'">'
                .(filled($captions[$url] ?? null) ? '<figcaption>'.e($captions[$url]).'</figcaption>' : '').'</figure>';
        };
        $html .= $imageHtml($cover);
        // PRO'ya özel yazının tamamı akışa konmaz; yalnız özet ve bağlantı.
        $body = $post->isProOnly() ? (string) ($post->excerpt ?: '') : (string) ($post->body ?: $post->excerpt ?: '');
        $data = json_decode($body, true);
        $inline = static fn ($value): string => EditorInlineHtml::render($value);
        if (is_array($data['blocks'] ?? null)) {
            foreach ($data['blocks'] as $block) {
                if (! is_array($block) || ! is_array($block['data'] ?? null)) continue;
                $d = $block['data'];
                $text = $inline($d['text'] ?? '');
                switch ($block['type'] ?? '') {
                    case 'header':
                        $level = min(4, max(2, (int) ($d['level'] ?? 2)));
                        $html .= '<h'.$level.'>'.$text.'</h'.$level.'>';
                        break;
                    case 'paragraph':
                        if ($text !== '') $html .= '<p>'.$text.'</p>';
                        break;
                    case 'quote':
                        $html .= '<blockquote><p>'.$text.'</p><cite>'.$inline($d['caption'] ?? '').'</cite></blockquote>';
                        break;
                    case 'list':
                        $tag = ($d['style'] ?? '') === 'ordered' ? 'ol' : 'ul';
                        $html .= '<'.$tag.'>';
                        foreach ((array) ($d['items'] ?? []) as $item) {
                            $html .= '<li>'.$inline(is_array($item) ? ($item['content'] ?? '') : $item).'</li>';
                        }
                        $html .= '</'.$tag.'>';
                        break;
                    case 'code':
                        $html .= '<pre><code>'.e(is_string($d['code'] ?? null) ? $d['code'] : '').'</code></pre>';
                        break;
                    case 'delimiter':
                        $html .= '<hr>';
                        break;
                    case 'table':
                        $html .= '<table>';
                        foreach ((array) ($d['content'] ?? []) as $row) {
                            if (! is_array($row)) continue;
                            $html .= '<tr>';
                            foreach ($row as $cell) $html .= '<td>'.$inline($cell).'</td>';
                            $html .= '</tr>';
                        }
                        $html .= '</table>';
                        break;
                    case 'postImage':
                        $path = $d['path'] ?? null;
                        if (is_string($path)) $html .= $imageHtml($gallery[$path] ?? null);
                        break;
                    case 'postGallery':
                        foreach ($gallery as $url) $html .= $imageHtml($url);
                        break;
                }
            }
        } else {
            foreach (preg_split('/\R{2,}/', trim($body)) ?: [] as $paragraph) {
                if ($paragraph !== '') $html .= '<p>'.nl2br(e($paragraph), false).'</p>';
            }
        }
        if ($post->isProOnly()) {
            return $html.'<p><a href="'.e(route('posts.show', ['post' => $post->slug])).'">Bu yazının tamamı OgraFi PRO üyelerine özel.</a></p>';
        }
        foreach ($gallery as $url) $html .= $imageHtml($url);
        return $html;
    }

    private function typeEnabled(RssSetting $settings, string $type): bool
    {
        return match ($type) {
            'all' => true,
            'latest' => $settings->latest_enabled,
            'author' => $settings->author_feeds_enabled,
            'channel' => $settings->channel_feeds_enabled,
            'tag' => $settings->tag_feeds_enabled,
            default => false,
        };
    }

    private function feedUrl(string $type, ?string $slug): string
    {
        return match ($type) {
            'latest' => url('/feed/latest.xml'),
            'author' => url('/feed/authors/'.rawurlencode((string) $slug).'.xml'),
            'channel' => url('/feed/channels/'.rawurlencode((string) $slug).'.xml'),
            'tag' => url('/feed/tags/'.rawurlencode((string) $slug).'.xml'),
            default => url('/rss'),
        };
    }

    private function cdataElement(string $name, string $value): string
    {
        // A CDATA section cannot contain its closing delimiter; split it safely.
        return '<'.$name.'><![CDATA['.str_replace(']]>', ']]]]><![CDATA[>', $this->xmlText($value)).']]></'.$name.'>'."\n";
    }

    private function xmlText(string $value): string
    {
        return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '';
    }

    private function element(string $name, string $value, array $attributes = [], bool $selfClosing = false): string
    {
        $attrs = '';
        foreach ($attributes as $key => $attribute) {
            $attrs .= ' '.$key.'="'.htmlspecialchars($this->xmlText((string) $attribute), ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"';
        }

        if ($selfClosing) {
            return '<'.$name.$attrs.' />'."\n";
        }

        return '<'.$name.$attrs.'>'.htmlspecialchars($this->xmlText($value), ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</'.$name.'>'."\n";
    }
}
