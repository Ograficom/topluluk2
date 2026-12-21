<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Yazı gövdesine otomatik bağlamsal iç bağlantı ekler: aynı etiket/kanal kümesindeki
 * kardeş yazıların adı (ör. "Göbekli Tepe", "Manas Destanı") metinde geçiyorsa ilk
 * geçişi o yazıya bağlanır. En fazla 3 bağlantı, her hedefe bir kez, mevcut
 * bağlantıların ve başlıkların içine asla dokunulmaz. Veritabanındaki içerik değişmez.
 */
final class ContextualLinks
{
    public const MAX_LINKS = 3;

    private const STOP = ['türkler', 'türkiye', 'türk', 'osmanlı', 'anadolu', 'tarih', 'tarihi', 'kültür', 'kültürü', 'dünya', 'insanlık', 'mitoloji', 'efsane'];
    private const GENERIC_TAIL = ['tarihi', 'kültürü', 'hakkında', 'nedir', 'kimdir', 'özellikleri', 'rehberi', 'gizemi'];

    public static function apply(Post $post, ?array $blocks): ?array
    {
        if (! is_array($blocks) || $blocks === []) return $blocks;
        $targets = self::targets($post);
        if ($targets === []) return $blocks;

        // Gövdede zaten bağlanmış hedefler tekrar bağlanmaz ve kotadan düşer.
        $used = [];
        $json = json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        foreach ($targets as $target) {
            if (str_contains($json, $target['path'].'"') || str_contains($json, $target['path'].'\\"')) $used[$target['path']] = true;
        }

        foreach ($blocks as $index => $block) {
            if (count($used) >= self::MAX_LINKS) break;
            if (! is_array($block) || ($block['type'] ?? '') !== 'paragraph') continue;
            $text = $block['data']['text'] ?? null;
            if (! is_string($text) || trim($text) === '') continue;
            // Tamamen kalın paragraf = ara başlık; bağlantı eklenmez.
            if (preg_match('~^\s*<(b|strong)>(?:(?!<br\b).)*</\1>\s*$~isu', $text)) continue;

            foreach ($targets as $target) {
                if (count($used) >= self::MAX_LINKS) break;
                if (isset($used[$target['path']])) continue;
                $linked = self::linkFirst($text, $target);
                if ($linked !== null) {
                    $text = $linked;
                    $used[$target['path']] = true;
                }
            }
            $blocks[$index]['data']['text'] = $text;
        }

        return $blocks;
    }

    /** @return list<array{path:string, phrases:list<string>}> */
    public static function targets(Post $post): array
    {
        $key = 'contextual-links:v1:'.$post->id.':'.optional($post->updated_at)->timestamp;

        return Cache::remember($key, now()->addHours(6), function () use ($post): array {
            $tagIds = $post->tagRecords()->pluck('tags.id');
            if ($tagIds->isEmpty() && ! $post->channel_id) return [];

            $base = fn () => TopicLinks::publicPosts(Post::query())->where('posts.id', '!=', $post->id)
                ->select('posts.id', 'posts.slug', 'posts.title', 'posts.published_at');
            $byTag = $tagIds->isEmpty() ? collect() : $base()
                ->whereHas('tagRecords', fn (Builder $tags) => $tags->whereIn('tags.id', $tagIds))
                ->withCount(['tagRecords as shared_tags' => fn (Builder $tags) => $tags->whereIn('tags.id', $tagIds)])
                ->orderByDesc('shared_tags')->orderByDesc('published_at')->limit(40)->get();
            $byChannel = ! $post->channel_id ? collect() : $base()
                ->where('posts.channel_id', $post->channel_id)->whereNotIn('posts.id', $byTag->pluck('id'))
                ->orderByDesc('published_at')->limit(40)->get();

            $targets = [];
            foreach ($byTag->concat($byChannel) as $sibling) {
                $phrases = self::phrases((string) $sibling->title);
                if ($phrases === []) continue;
                $targets[] = ['path' => '/'.ltrim((string) parse_url(route('posts.show', $sibling), PHP_URL_PATH), '/'), 'phrases' => $phrases];
            }

            return $targets;
        });
    }

    /** Başlıktan metinde geçebilecek özgün konu adlarını çıkarır. @return list<string> */
    public static function phrases(string $title): array
    {
        $title = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        if ($title === '') return [];

        $candidates = [$title];
        if (preg_match('/^(.*?)\s*\(([^)]+)\)/u', $title, $m)) {
            $candidates[] = $m[1];
            $candidates[] = $m[2];
        }
        $head = preg_split('/\s*(?:[:|?!]|\s[–—-]\s|,)\s*/u', $title)[0] ?? $title;
        $candidates[] = $head;
        foreach (preg_split('/\s+ve\s+/u', $head) ?: [] as $part) $candidates[] = $part;

        $out = [];
        foreach ($candidates as $candidate) {
            $candidate = trim($candidate, " \t\"'“”‘’.");
            $words = preg_split('/\s+/u', $candidate) ?: [];
            while (count($words) > 1 && in_array(Str::lower(end($words)), self::GENERIC_TAIL, true)) array_pop($words);
            // Baştaki "12000 yıllık" gibi sayısal/küçük harfli ekler özgün ad değildir.
            $candidate = implode(' ', $words);
            if ($candidate === '' || mb_strlen($candidate) < 4) continue;
            if (count($words) > 6) continue;
            if (count($words) === 1 && (mb_strlen($candidate) < 7 || in_array(Str::lower($candidate), self::STOP, true))) continue;
            // Özel ad olmalı: ilk kelime büyük harfle başlar.
            if (! preg_match('/^\p{Lu}/u', $candidate)) continue;
            if (in_array(Str::lower($candidate), self::STOP, true)) continue;
            $out[Str::lower($candidate)] = $candidate;
        }
        $out = array_values($out);
        usort($out, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        return $out;
    }

    /** HTML içinde, <a>/<code> dışındaki ilk eşleşmeyi bağlar; eşleşme yoksa null. */
    private static function linkFirst(string $html, array $target): ?string
    {
        $parts = preg_split('/(<[^>]*>)/u', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) return null;
        $blocked = 0;
        foreach ($parts as $i => $part) {
            if ($part === '') continue;
            if ($part[0] === '<') {
                if (preg_match('~^<(a|code)\b~i', $part)) $blocked++;
                elseif (preg_match('~^</(a|code)\s*>~i', $part)) $blocked = max(0, $blocked - 1);
                continue;
            }
            if ($blocked > 0) continue;
            foreach ($target['phrases'] as $phrase) {
                $pattern = '/(?<![\p{L}\p{N}])('.str_replace('\ ', '(?:\s|&nbsp;)+', preg_quote($phrase, '/')).')(?=$|[^\p{L}\p{N}])/u';
                if (preg_match($pattern, $part, $m, PREG_OFFSET_CAPTURE)) {
                    [$match, $offset] = $m[1];
                    $parts[$i] = substr($part, 0, $offset)
                        .'<a href="'.htmlspecialchars($target['path'], ENT_QUOTES, 'UTF-8').'">'.$match.'</a>'
                        .substr($part, $offset + strlen($match));

                    return implode('', $parts);
                }
            }
        }

        return null;
    }
}
