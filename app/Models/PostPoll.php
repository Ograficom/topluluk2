<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PostPoll extends Model
{
    protected $fillable = ['post_id', 'question', 'closes_at', 'votes_count'];

    protected function casts(): array
    {
        return ['closes_at' => 'datetime', 'votes_count' => 'integer'];
    }

    public function post(): BelongsTo { return $this->belongsTo(Post::class); }
    public function options(): HasMany { return $this->hasMany(PostPollOption::class)->orderBy('position')->orderBy('id'); }
    public function votes(): HasMany { return $this->hasMany(PostPollVote::class); }

    public function isClosed(): bool
    {
        return $this->closes_at !== null && $this->closes_at->isPast();
    }

    public function voteOf(?User $user): ?PostPollVote
    {
        if (! $user) return null;

        return $this->relationLoaded('viewerVote')
            ? $this->getRelation('viewerVote')
            : $this->votes()->where('user_id', $user->id)->first();
    }
}
