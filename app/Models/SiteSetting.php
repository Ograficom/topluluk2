<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    public const DEFAULT_BRAND_NAME = 'Repost';

    protected $fillable = [
        'brand_name',
        'brand_logo_path',
        'favicon_path',
        'admin_header_color', 'site_header_color',
        'footer_year',
        'instagram_url',
        'telegram_url',
        'threads_url',
        'google_login_enabled',
        'google_client_id',
        'google_client_secret',
        'yandex_login_enabled',
        'yandex_client_id',
        'yandex_client_secret',
        'facebook_login_enabled',
        'facebook_client_id',
        'facebook_client_secret',
        'advertisement_daily_price',
        'advertisement_creation_enabled',
        'seo_default_title', 'seo_default_description', 'seo_default_keywords', 'seo_og_image',
        'home_seo_title', 'home_seo_description', 'home_seo_keywords', 'home_seo_index',
        'comment_spam_enabled', 'comment_spam_words', 'comment_spam_max_links', 'comment_spam_rate_limit',
        'post_spam_enabled', 'post_spam_words',
        'pwa_enabled', 'pwa_name', 'pwa_short_name', 'pwa_description',
        'pwa_start_url', 'pwa_display', 'pwa_orientation', 'pwa_theme_color',
        'pwa_background_color', 'pwa_icon_192_path', 'pwa_icon_512_path',
        'pwa_maskable_icon_512_path', 'pwa_offline_title', 'pwa_offline_message', 'pwa_advanced',
    ];

    protected function casts(): array
    {
        return [
            'google_login_enabled' => 'boolean',
            'yandex_login_enabled' => 'boolean',
            'google_client_secret' => 'encrypted',
            'yandex_client_secret' => 'encrypted',
            'facebook_login_enabled' => 'boolean',
            'facebook_client_secret' => 'encrypted',
            'advertisement_daily_price' => 'decimal:2',
            'advertisement_creation_enabled' => 'boolean',
            'home_seo_index' => 'boolean',
            'comment_spam_enabled' => 'boolean',
            'comment_spam_words' => 'array',
            'comment_spam_max_links' => 'integer',
            'comment_spam_rate_limit' => 'integer',
            'post_spam_enabled' => 'boolean',
            'pwa_enabled' => 'boolean',
            'pwa_advanced' => 'array',
            'post_spam_words' => 'array',
        ];
    }

    public function isGoogleLoginEnabled(): bool
    {
        return $this->google_login_enabled && filled($this->google_client_id) && filled($this->google_client_secret);
    }

    public function isYandexLoginEnabled(): bool
    {
        return $this->yandex_login_enabled && filled($this->yandex_client_id) && filled($this->yandex_client_secret);
    }

    public function isFacebookLoginEnabled(): bool
    {
        return $this->facebook_login_enabled && filled($this->facebook_client_id) && filled($this->facebook_client_secret);
    }

    /** Sosyal giriş sağlayıcısı açık mı (google, yandex, facebook). */
    public function isSocialLoginEnabled(string $provider): bool
    {
        return match ($provider) {
            'google' => $this->isGoogleLoginEnabled(),
            'yandex' => $this->isYandexLoginEnabled(),
            'facebook' => $this->isFacebookLoginEnabled(),
            default => false,
        };
    }

    public static function advertisementCreationEnabled(): bool
    {
        return (bool) (static::current()?->getAttribute('advertisement_creation_enabled') ?? true);
    }

    /** Varsayılan sosyal paylaşım görselinin mutlak URL'i (yoksa null). */
    public function shareImageUrl(): ?string
    {
        $path = $this->seo_og_image;
        if (blank($path)) return null;
        if (filter_var($path, FILTER_VALIDATE_URL)) return $path;
        if (! \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) return null;

        // Dosya değişince sosyal ağların önbelleği de yenilensin diye sürüm parametresi eklenir.
        $url = route('site-branding.share-image', ['v' => substr(md5($path), 0, 10)]);

        // Site HTTPS ile yayındaysa crawler'lara her zaman HTTPS adres verilir.
        if (str_starts_with((string) config('app.url'), 'https://') || request()->isSecure()) {
            $url = preg_replace('#^http://#', 'https://', $url);
        }

        return $url;
    }

    /** Varsayılan paylaşım görselinin genişlik, yükseklik ve MIME bilgisi. */
    public function shareImageDetails(): array
    {
        $path = $this->seo_og_image;
        if (blank($path) || filter_var($path, FILTER_VALIDATE_URL)) return [];

        try {
            $disk = \Illuminate\Support\Facades\Storage::disk('public');
            if (! $disk->exists($path)) return [];
            $info = @getimagesize($disk->path($path));
        } catch (\Throwable) {
            return [];
        }

        if (! is_array($info) || ! in_array($info['mime'] ?? '', ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) return [];

        return ['width' => $info[0], 'height' => $info[1], 'type' => $info['mime']];
    }

    /** Kayıtlı üst çubuk rengi (#RRGGBB) ya da null: varsayılan renk kullanılır. */
    public function headerColor(string $area): ?string
    {
        $color = $this->getAttribute($area.'_header_color');

        return is_string($color) && preg_match('/^#[0-9a-f]{6}$/i', $color) ? $color : null;
    }

    /** Rengin üstünde beyaz yazı siyahtan daha mı okunur (WCAG bağıl parlaklığı)? */
    public static function isDarkColor(string $hex): bool
    {
        [$r, $g, $b] = array_map(function (string $part): float {
            $value = hexdec($part) / 255;

            return $value <= .04045 ? $value / 12.92 : (($value + .055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return .2126 * $r + .7152 * $g + .0722 * $b < .179;
    }

    public static function current(): ?self
    {
        return static::query()->find(1);
    }

    public function brandLogoUrl(): ?string
    {
        return filled($this->brand_logo_path)
            ? '/site-branding/logo'
            : null;
    }

    public function faviconUrl(): ?string
    {
        return filled($this->favicon_path)
            ? '/site-branding/favicon'
            : null;
    }

    public function faviconMimeType(): ?string
    {
        if (blank($this->favicon_path)) {
            return null;
        }

        return match (strtolower(pathinfo($this->favicon_path, PATHINFO_EXTENSION))) {
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'ico' => 'image/x-icon',
            'webp' => 'image/webp',
            default => null,
        };
    }
}
