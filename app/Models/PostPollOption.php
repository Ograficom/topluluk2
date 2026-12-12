<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostPollOption extends Model
{
    protected $fillable = ['post_poll_id', 'text', 'position', 'votes_count'];

    protected function casts(): array
    {
        return ['position' => 'integer', 'votes_count' => 'integer'];
    }

    public function poll(): BelongsTo { return $this->belongsTo(PostPoll::class, 'post_poll_id'); }
}
