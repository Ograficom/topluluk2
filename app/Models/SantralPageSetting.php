<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SantralPageSetting extends Model
{
    protected $table = 'santral_page_settings';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'steps' => 'array',
            'slides' => 'array',
            'seo_tags' => 'array',
            'packages' => 'array',
            'public_enabled' => 'boolean',
        ];
    }

    public static function isPublicEnabled(): bool
    {
        if (! Schema::hasColumn('santral_page_settings', 'public_enabled')) {
            return true;
        }

        return (bool) (static::query()->whereKey(1)->value('public_enabled') ?? true);
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1]);
    }
}
