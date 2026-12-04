<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bir üyenin kazandığı koleksiyon rozeti. Aylık rozetlerde period ayı tutar (2026-11), diğerlerinde boştur. */
class UserCollectible extends Model
{
    protected $fillable = ['user_id', 'collectible_id', 'period', 'rank', 'awarded_at'];

    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'awarded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function collectible(): BelongsTo
    {
        return $this->belongsTo(Collectible::class);
    }
}
