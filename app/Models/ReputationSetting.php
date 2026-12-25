<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReputationSetting extends Model
{
    protected $fillable = [
        'enabled', 'exclude_company_accounts', 'post_points', 'comment_points',
        'post_like_points', 'comment_like_points', 'reward_badges', 'tasks',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'exclude_company_accounts' => 'boolean',
            'reward_badges' => 'array',
            'tasks' => 'array',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1]);
    }

    /** Puan eşiği boş bırakılan rozetler puanla kazanılmaz; yalnızca görevle veya elle verilir. */
    public static function badgeEarnedByScore(array $badge, int $score): bool
    {
        return filled($badge['required_points'] ?? null) && (int) $badge['required_points'] <= $score;
    }
}
