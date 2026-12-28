<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReelComment extends Model
{
    protected $fillable = ['reel_id', 'user_id', 'body'];

    public function reel(): BelongsTo
    {
        return $this->belongsTo(Reel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function canBeDeletedBy(?User $user): bool
    {
        return $user !== null && ($user->is_admin || $user->id === $this->user_id);
    }
}
