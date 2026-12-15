<?php

namespace App\Support;

use App\Models\Post;
use App\Models\User;

/**
 * Yorum izni (Ayarlar > Hesap ayarları > Yorumlar): yazar yazılarına kimin yorum yapabileceğini seçer.
 * Yazar kendisi ve yöneticiler her zaman yorum yapabilir. Sütun yoksa (göç çalışmadıysa) herkes yapabilir.
 */
final class CommentPolicy
{
    public const OPTIONS = [
        'everyone' => 'Herkes',
        'followers' => 'Yalnız takipçilerim',
        'nobody' => 'Kimse, yorumlar kapalı',
    ];

    public static function allows(?User $viewer, Post $post): bool
    {
        $author = $post->user;

        if (! $viewer || ! $author || $viewer->is($author) || $viewer->is_admin) {
            return $viewer !== null;
        }

        return match ($author->comment_policy ?? 'everyone') {
            'nobody' => false,
            'followers' => $author->followers()->whereKey($viewer->getKey())->exists(),
            default => true,
        };
    }

    /** Yorum yapamayana gösterilecek kısa açıklama (izin "herkes" ise null). */
    public static function reason(Post $post): ?string
    {
        return match ($post->user?->comment_policy) {
            'nobody' => 'Yazar bu yazıya yorumları kapattı.',
            'followers' => 'Bu yazıya yalnız yazarın takipçileri yorum yapabilir.',
            default => null,
        };
    }
}
