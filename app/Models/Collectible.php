<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Koleksiyondaki bir rozet (dtf.ru/collectibles'taki başarılar gibi). Kural, rozetin nasıl kazanıldığını söyler;
 * eşik kurala göre yıl, gün ya da ay sonundaki sıra sınırıdır. Kazananlar user_collectibles tablosundadır.
 */
class Collectible extends Model
{
    public const CATEGORY_STREAK_THRESHOLD = 10;

    public const RULES = [
        'top_authors' => 'Ayın yazarları (sıraya göre)',
        'top_commenters' => 'Ayın yorumcuları (sıraya göre)',
        'streak' => 'Ardışık giriş serisi',
        'category_streak' => 'Ardışık kategori paylaşımı',
        'years' => 'Sitedeki yıl',
        'posts_count' => 'Yayınlanan yazı sayısı',
        'followers_count' => 'Takipçi sayısı',
        'manual' => 'Yönetici verir',
    ];

    /** Her ay sonunda sıralamaya göre verilen kurallar. */
    public const MONTHLY_RULES = ['top_authors', 'top_commenters'];

    protected $fillable = ['key', 'name', 'description', 'image', 'rule', 'threshold', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'threshold' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $collectible): void {
            if ($collectible->rule === 'category_streak') {
                $collectible->threshold = self::CATEGORY_STREAK_THRESHOLD;
            }
        });

        static::creating(function (self $collectible): void {
            if (blank($collectible->key)) {
                $collectible->key = Str::limit(Str::slug($collectible->name) ?: 'rozet', 60, '').'-'.Str::lower(Str::random(6));
            }
        });
    }

    public function owners(): HasMany
    {
        return $this->hasMany(UserCollectible::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function isMonthly(): bool
    {
        return in_array($this->rule, self::MONTHLY_RULES, true);
    }

    public function imageUrl(): ?string
    {
        return filled($this->image) ? Storage::disk('public')->url($this->image) : null;
    }

    /** Panelde ve kart altında gösterilen kısa kural metni: "30 gün", "İlk 10", "Yönetici verir". */
    public function ruleSummary(): string
    {
        return match ($this->rule) {
            'top_authors', 'top_commenters' => $this->threshold <= 1 ? 'Ayın birincisi' : 'Ayın ilk '.$this->threshold,
            'streak' => $this->threshold.' gün üst üste',
            'category_streak' => 'Aynı kategoride art arda '.self::CATEGORY_STREAK_THRESHOLD.' içerik',
            'years' => $this->threshold.' yıl üye',
            default => 'Yönetici verir',
        };
    }
}
