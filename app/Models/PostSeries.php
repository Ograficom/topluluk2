<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Yazarın birbirine bağlı yazılarını sıralı bir seride toplar (ör. "Türk boyları 1/5"). */
class PostSeries extends Model
{
    protected $table = 'post_series';

    protected $fillable = ['user_id', 'title', 'slug'];

    public static function createFor(User $user, string $title): self
    {
        $title = mb_substr(trim(preg_replace('/\s+/u', ' ', $title) ?? ''), 0, 120);
        $base = Str::limit(Str::slug($title) ?: 'seri', 140, '');
        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (self::query()->where('slug', $slug)->exists());

        return self::create(['user_id' => $user->id, 'title' => $title, 'slug' => $slug]);
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class)->withTrashed(); }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'series_id')->orderBy('series_position')->orderBy('published_at')->orderBy('id');
    }

    public function getRouteKeyName(): string { return 'slug'; }
}
