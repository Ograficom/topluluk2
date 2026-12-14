<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/** Favorilerdeki klasör (Okunacaklar, Kaynaklar…). İstenirse herkese açık bağlantıyla paylaşılır. */
class BookmarkFolder extends Model
{
    /** Ücretsiz üyelerin klasör sınırı; PRO üyelerde sınır yoktur (limitFor). */
    public const MAX_PER_USER = 30;

    /** Kullanıcının oluşturabileceği en fazla klasör sayısı; PRO için null (sınırsız). */
    public static function limitFor(?User $user): ?int
    {
        return $user?->isPro() ? null : self::MAX_PER_USER;
    }

    public static function canCreate(User $user): bool
    {
        $limit = self::limitFor($user);

        return $limit === null || $user->bookmarkFolders()->count() < $limit;
    }

    protected $fillable = ['user_id', 'name', 'slug', 'is_public', 'position'];

    protected function casts(): array
    {
        return ['is_public' => 'boolean', 'position' => 'integer'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'post_bookmarks', 'bookmark_folder_id', 'post_id')->withTimestamps();
    }

    public static function uniqueSlugFor(User $user, string $name, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($name) ?: 'klasor', 70, '');
        $slug = $base;
        for ($i = 2; self::query()->where('user_id', $user->id)->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    public function publicUrl(): string
    {
        return route('favorites.folders.public', ['identifier' => $this->user->getRouteKey(), 'folder' => $this->slug]);
    }
}
