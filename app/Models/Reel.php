<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reel extends Model
{
    protected $fillable = [
        'reel_source_id', 'platform', 'external_id', 'url', 'title', 'author_name', 'thumbnail_url', 'video_url',
        'is_active', 'published_at',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'published_at' => 'datetime'];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(ReelSource::class, 'reel_source_id');
    }
}
