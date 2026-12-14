<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'password', 'is_admin', 'is_company', 'is_company_verified', 'username', 'full_name',
        'signature', 'bio', 'avatar_path', 'website', 'instagram', 'telegram',
        'threads', 'youtube', 'timezone', 'show_adult_content', 'notify_replies',
        'notify_posts', 'notify_announcements', 'notification_preferences', 'is_verified', 'verification_status',
        'verification_reason', 'verification_requested_at', 'two_factor_secret',
        'two_factor_recovery_codes',
        // Yeni ayarlar bölümü (2026-12-03): yorum izni, akış, görünüş. pro_until yalnız yönetici onayıyla değişir.
        'comment_policy', 'feed_default', 'muted_words', 'muted_channels', 'theme', 'accent',
        'editorial_role',
        // Yazara destek bağlantısı (2026-12-13): yalnız https; yazının altında "Yazarı destekle" düğmesi.
        'support_url',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'shop_customer_profile',
        'profile_note', 'profile_note_audience', 'profile_note_color', 'profile_note_days', 'profile_note_expires_at', 'profile_note_is_spam',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_company' => 'boolean',
            'is_company_verified' => 'boolean',
            'is_verified' => 'boolean',
            'show_adult_content' => 'boolean',
            'notify_replies' => 'boolean',
            'notify_posts' => 'boolean',
            'notify_announcements' => 'boolean',
            'notification_preferences' => 'array',
            'verification_requested_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'shop_customer_profile' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'muted_words' => 'array',
            'muted_channels' => 'array',
            'pro_until' => 'datetime',
            'profile_note_expires_at' => 'datetime',
            'profile_note_is_spam' => 'boolean',
        ];
    }

    /** Yazının altındaki "Yazarı destekle" bağlantısı; göç çalışmadıysa ya da güvenli değilse null. */
    public function supportUrl(): ?string
    {
        if (! \App\Support\SchemaFeatures::has('users', 'support_url')) return null;
        $url = trim((string) ($this->attributes['support_url'] ?? ''));
        if ($url === '' || ! str_starts_with(strtolower($url), 'https://') || ! filter_var($url, FILTER_VALIDATE_URL)) return null;
        return $url;
    }

    /** PRO çerçevesi için hazır renkler (Ayarlar > Tasarım). */
    public const AVATAR_FRAMES = [
        '#2AA8FF' => 'Buz mavisi',
        '#D4A63A' => 'Altın',
        '#E0457B' => 'Gül',
        '#1FB57A' => 'Zümrüt',
        '#8B5CF6' => 'Ametist',
        '#F05A28' => 'Alev',
    ];

    public const AVATAR_FRAME_DEFAULT = '#2AA8FF';

    /** PRO üyenin profil fotoğrafı çerçeve rengi; PRO değilse ya da kapattıysa null. */
    public function avatarFrameColor(): ?string
    {
        if (! $this->isPro()) return null;
        $value = \App\Support\SchemaFeatures::has('users', 'avatar_frame') ? ($this->attributes['avatar_frame'] ?? null) : null;
        if ($value === 'kapali') return null;
        if (is_string($value) && preg_match('/\A#[0-9a-fA-F]{6}\z/', $value)) return strtoupper($value);
        if ($value === 'tema') {
            $accent = $this->attributes['accent'] ?? null;
            if (is_string($accent) && preg_match('/\A#[0-9a-fA-F]{6}\z/', $accent)) return strtoupper($accent);
            return (string) (config('redesign.accents.'.($accent ?: 'mavi').'.light') ?: self::AVATAR_FRAME_DEFAULT);
        }

        return self::AVATAR_FRAME_DEFAULT;
    }

    /** Pro abonelik süresi bitmemiş mi (yeni ayarlar bölümü, ProSubscription). */
    public function isPro(): bool
    {
        return $this->pro_until !== null && $this->pro_until->isFuture();
    }

    public function proSubscriptions(): HasMany
    {
        return $this->hasMany(ProSubscription::class);
    }

    public function getRouteKeyName(): string
    {
        return 'username';
    }

    public function getRouteKey(): mixed
    {
        // Legacy accounts can have no public username or an email as username.
        // Use the existing numeric profile lookup rather than exposing an email.
        $username = $this->username;

        return filled($username) && ! filter_var($username, FILTER_VALIDATE_EMAIL)
            ? $username
            : $this->getKey();
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if ($field === null || $field === $this->getRouteKeyName()) {
            $user = parent::resolveRouteBinding($value, $field);
            if ($user || ! ctype_digit((string) $value)) return $user;

            return $this->whereKey($value)->first();
        }

        return parent::resolveRouteBinding($value, $field);
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            $user->is_verified = $user->verification_status === 'approved';
        });
    }

    public function socialAccounts(): HasMany { return $this->hasMany(SocialAccount::class); }
    public function posts(): HasMany { return $this->hasMany(Post::class); }
    public function advertisements(): HasMany { return $this->hasMany(Advertisement::class); }
    public function comments(): HasMany { return $this->hasMany(Comment::class); }
    public function following(): BelongsToMany { return $this->belongsToMany(self::class, 'user_follows', 'follower_id', 'following_id')->withTimestamps(); }
    public function channels(): BelongsToMany { return $this->belongsToMany(Channel::class, 'channel_subscriptions')->withTimestamps(); }
    public function followers(): BelongsToMany { return $this->belongsToMany(self::class, 'user_follows', 'following_id', 'follower_id')->withTimestamps(); }
    public function bookmarks(): BelongsToMany { return $this->belongsToMany(Post::class, 'post_bookmarks')->withPivot('bookmark_folder_id')->withTimestamps(); }
    public function followedTags(): BelongsToMany { return $this->belongsToMany(Tag::class, 'tag_follows')->withTimestamps(); }
    public function bookmarkFolders(): HasMany { return $this->hasMany(BookmarkFolder::class)->orderBy('position')->orderBy('id'); }
    public function postSeries(): HasMany { return $this->hasMany(PostSeries::class); }
    public function conversations(): BelongsToMany { return $this->belongsToMany(Conversation::class, 'conversation_user')->withPivot('last_read_at')->withTimestamps(); }
    public function sentMessages(): HasMany { return $this->hasMany(Message::class); }
    public function reactions(): HasMany { return $this->hasMany(PostReaction::class); }
    public function reposts(): HasMany { return $this->hasMany(PostRepost::class); }
    public function reputationTransactions(): HasMany { return $this->hasMany(ReputationTransaction::class); }
    public function taskCompletions(): HasMany { return $this->hasMany(TaskCompletion::class); }

    public function blockedUsers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_blocks', 'user_id', 'blocked_user_id')->withTimestamps();
    }

    public function blockedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_blocks', 'blocked_user_id', 'user_id')->withTimestamps();
    }

    public function hasVerifiedBadge(): bool
    {
        return ! $this->is_company && $this->is_verified && $this->verification_status === 'approved';
    }

    public function hasVerifiedCompanyBadge(): bool
    {
        return $this->is_company && $this->is_company_verified;
    }

    public function editorialRoleLabel(): ?string
    {
        return match ($this->editorial_role) {
            'author' => 'Yazar',
            'moderator' => 'Moderatör',
            'editor' => 'Editör',
            'chief_editor' => 'Baş editör',
            default => null,
        };
    }

    public function displayName(): string
    {
        $name = $this->full_name ?: $this->name ?: $this->username;
        if (is_string($name) && filter_var($name, FILTER_VALIDATE_EMAIL)) return (string) str($name)->before('@');
        return filled($name) ? (string) $name : 'OgraFi kullanıcısı';
    }

    public function publicUsername(): ?string
    {
        if (blank($this->username)) return null;
        if (filter_var($this->username, FILTER_VALIDATE_EMAIL)) return (string) str($this->username)->before('@');
        return $this->username;
    }

    public function avatarUrl(): string
    {
        if (filled($this->avatar_path)) {
            return asset('storage/'.$this->avatar_path);
        }

        $providerAvatar = $this->socialAccounts()
            ->whereNotNull('provider_avatar_url')
            ->where('provider_avatar_url', '<>', '')
            ->orderByRaw("CASE provider WHEN 'google' THEN 0 WHEN 'yandex' THEN 1 ELSE 2 END")
            ->value('provider_avatar_url');

        return filled($providerAvatar)
            ? $providerAvatar
            : asset('assets/img/noavatar.png');
    }

    public function coverUrl(): ?string
    {
        return filled($this->cover_path ?? null) ? asset('storage/'.$this->cover_path) : null;
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at !== null && $this->last_seen_at->greaterThanOrEqualTo(now()->subMinutes(2));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_admin;
    }
}
