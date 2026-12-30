<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reel extends Model
{
    protected $fillable = [
        'user_id', 'reel_source_id', 'platform', 'external_id', 'url', 'title', 'author_name', 'thumbnail_url', 'video_url',
        'is_active', 'published_at',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'published_at' => 'datetime'];
    }

    /** Reels'in altında adı ve fotoğrafı görünen Ografi üyesi. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(ReelLike::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ReelComment::class);
    }

    /** Bu videoyu favorilerine kaydeden üyeler. */
    public function savedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'reel_bookmarks')->withTimestamps();
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(ReelSource::class, 'reel_source_id');
    }
}
