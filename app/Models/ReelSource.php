<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Reels'i otomatik çekilen kanal (YouTube, Instagram, Facebook, TikTok, X). */
class ReelSource extends Model
{
    protected $fillable = [
        'user_id', 'platform', 'handle', 'external_id', 'access_token', 'refresh_token', 'client_key', 'client_secret',
        'token_expires_at', 'cursor', 'is_active', 'last_fetched_at', 'last_error',
    ];

    protected $hidden = ['access_token', 'refresh_token', 'client_key', 'client_secret'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'client_key' => 'encrypted',
            'client_secret' => 'encrypted',
            'is_active' => 'boolean',
            'token_expires_at' => 'datetime',
            'last_fetched_at' => 'datetime',
        ];
    }

    /** Reels'in altında adı ve fotoğrafı görünen Ografi üyesi. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reels(): HasMany
    {
        return $this->hasMany(Reel::class);
    }

    /** TikTok hesabı uygulamaya henüz izin vermedi. */
    public function needsTikTokLogin(): bool
    {
        return $this->platform === 'tiktok' && blank($this->refresh_token);
    }
}
