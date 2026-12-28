<?php

namespace App\Support;

use App\Models\CommentReaction;
use App\Models\PostReaction;
use App\Models\ReelLike;
use Illuminate\Support\Facades\Schema;

/**
 * Emoji tepkileri (yeni tasarım). Liste config/redesign.php içinde. Kişi başına bir tepki vardır; 👎 beğenmeme
 * (dislike), öteki her emoji beğeni (like) sayılır, böylece beğeni sayıları, puan ve bildirimler eskisi gibi çalışır.
 */
final class Reactions
{
    /** @var array<string, bool> */
    private static array $emojiColumns = [];

    /**
     * Göç (emoji sütunu) çalışmadan yeni kod sunucuya gelirse tepkiler bozulmasın diye: sütun yoksa emoji yazılmaz ve okunmaz,
     * her şey eskisi gibi (beğeni ❤️, beğenmeme 👎) çalışır.
     */
    public static function hasEmojiColumn(string $table = 'post_reactions'): bool
    {
        return self::$emojiColumns[$table] ??= Schema::hasColumn($table, 'emoji');
    }

    /** @return list<string> */
    public static function allowed(): array
    {
        return ReactionPickerSettings::allowed();
    }

    public static function isAllowed(?string $emoji): bool
    {
        return is_string($emoji) && in_array($emoji, self::allowed(), true);
    }

    public static function typeFor(string $emoji): string
    {
        return (CustomReactions::catalog()[$emoji]['dislike'] ?? in_array($emoji, config('redesign.reactions.dislike', []), true)) ? PostReaction::DISLIKE : PostReaction::LIKE;
    }

    /** Eski kayıtların (emoji boş) görünen emojisi. */
    public static function display(?string $emoji, ?string $type = PostReaction::LIKE): string
    {
        if (filled($emoji)) {
            return CustomReactions::tokenFor($emoji);
        }

        return CustomReactions::tokenFor($type === PostReaction::DISLIKE
            ? config('redesign.reactions.dislike_default', '👎')
            : config('redesign.reactions.like_default', '❤️'));
    }

    /**
     * Yazıların tepki özetleri: [post_id => [['emoji' => '🔥', 'count' => 3], ...]], çoktan aza.
     *
     * @param  iterable<int>  $postIds
     * @return array<int, list<array{emoji: string, count: int}>>
     */
    public static function forPosts(iterable $postIds): array
    {
        $ids = collect($postIds)->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $rows = self::hasEmojiColumn('post_reactions')
            ? PostReaction::query()->whereIn('post_id', $ids)->selectRaw('post_id, type, emoji, count(*) as aggregate')->groupBy('post_id', 'type', 'emoji')->get()
            : PostReaction::query()->whereIn('post_id', $ids)->selectRaw('post_id, type, count(*) as aggregate')->groupBy('post_id', 'type')->get();

        return self::summarise($rows, 'post_id', fn ($row) => self::display($row->emoji, $row->type));
    }

    /** @return list<array{emoji: string, count: int}> */
    public static function forPost(int $postId): array
    {
        return self::forPosts([$postId])[$postId] ?? [];
    }

    /**
     * Yorumların tepki özetleri: [comment_id => [['emoji' => '❤️', 'count' => 2], ...]].
     *
     * @param  iterable<int>  $commentIds
     * @return array<int, list<array{emoji: string, count: int}>>
     */
    public static function forComments(iterable $commentIds): array
    {
        $ids = collect($commentIds)->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $rows = self::hasEmojiColumn('comment_reactions')
            ? CommentReaction::query()->whereIn('comment_id', $ids)->selectRaw('comment_id, emoji, count(*) as aggregate')->groupBy('comment_id', 'emoji')->get()
            : CommentReaction::query()->whereIn('comment_id', $ids)->selectRaw('comment_id, count(*) as aggregate')->groupBy('comment_id')->get();

        return self::summarise($rows, 'comment_id', fn ($row) => self::display($row->emoji));
    }

    /**
     * Dışarıdan gelen reels'in tepki özetleri: [reel_id => [['emoji' => '❤️', 'count' => 2], ...]].
     *
     * @param  iterable<int>  $reelIds
     * @return array<int, list<array{emoji: string, count: int}>>
     */
    public static function forReels(iterable $reelIds): array
    {
        $ids = collect($reelIds)->filter()->unique()->values();
        if ($ids->isEmpty()) return [];
        $rows = self::hasEmojiColumn('reel_likes')
            ? ReelLike::query()->whereIn('reel_id', $ids)->selectRaw('reel_id, emoji, count(*) as aggregate')->groupBy('reel_id', 'emoji')->get()
            : ReelLike::query()->whereIn('reel_id', $ids)->selectRaw('reel_id, count(*) as aggregate')->groupBy('reel_id')->get();

        return self::summarise($rows, 'reel_id', fn ($row) => self::display($row->emoji));
    }

    /** @return array<int, list<array{emoji: string, count: int}>> */
    private static function summarise($rows, string $key, callable $emojiOf): array
    {
        $summary = [];

        foreach ($rows as $row) {
            $emoji = $emojiOf($row);
            $summary[$row->{$key}][$emoji] = ($summary[$row->{$key}][$emoji] ?? 0) + (int) $row->aggregate;
        }

        $order = array_flip(self::allowed());

        return array_map(function (array $counts) use ($order) {
            uksort($counts, fn ($a, $b) => [$counts[$b], $order[$a] ?? 999] <=> [$counts[$a], $order[$b] ?? 999]);

            return array_map(fn ($emoji, $count) => ['emoji' => (string) $emoji, 'count' => $count], array_keys($counts), $counts);
        }, $summary);
    }
}
