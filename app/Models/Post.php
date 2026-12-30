<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Post extends Model
{
    /** Bir gönderide en fazla etiket sayısı. */
    public const MAX_TAGS = 5;

    use HasFactory;

    protected static function booted(): void
    {
        // Yayına alınan yazı (yönetim panelinden de olsa) artık taslak sayılmaz.
        static::saving(function (Post $post): void {
            if ($post->is_published && $post->is_draft) $post->is_draft = false;
        });

        static::created(function (Post $post): void {
            $post->awardPublicationReputation();
        });

        static::updated(function (Post $post): void {
            // Count real content edits only, not impressions, reactions or timestamps.
            $editor = auth()->user();
            if ($editor && ($post->getOriginal('is_published') || $post->getOriginal('published_at'))
                && $post->wasChanged(['title', 'body', 'excerpt', 'channel_id', 'cover_image', 'media',
                    'video_url', 'video_path', 'tags', 'location', 'meta_description', 'content_source', 'is_adult', 'show_toc', 'is_panorama', 'audience'])) {
                $historyRow = [
                    'post_id' => $post->id,
                    'editor_id' => $editor->getAuthIdentifier(),
                    'editor_name' => mb_substr($editor->displayName(), 0, 255),
                    'edited_at' => now(),
                ];
                // Sürüm karşılaştırması: yalnız başlık/metin değiştiyse önceki ve yeni düz metin saklanır.
                if ($post->wasChanged(['title', 'body']) && \App\Support\SchemaFeatures::has('post_edit_histories', 'previous_text')) {
                    $historyRow['previous_title'] = mb_substr((string) $post->getOriginal('title'), 0, 255);
                    $historyRow['previous_text'] = \App\Support\PostRevisionText::fromBody($post->getOriginal('body'));
                    $historyRow['current_text'] = \App\Support\PostRevisionText::fromBody($post->body);
                }
                \Illuminate\Support\Facades\DB::table('post_edit_histories')->insert($historyRow);
            }
            if ($post->wasChanged(['is_published', 'is_spam'])) {
                $post->awardPublicationReputation();
            }
        });
    }

    private function awardPublicationReputation(): void
    {
        if (! $this->is_published || $this->is_spam || $this->advertisement_id || $this->quoted_post_id || ! $this->user) {
            return;
        }

        app(\App\Services\ReputationService::class)->award(
            $this->user,
            \App\Services\ReputationService::POST_PUBLISHED,
            'post:'.$this->id.':published',
            'Yazı yayınladı',
            self::class,
            $this->id,
        );

        app(\App\Services\CommunityTaskService::class)->completeAvailableTasks($this->user);

        // "İlk yazı", "10 yazı" gibi yazı sayısı rozetleri; yayını hiçbir koşulda bozmaz.
        try {
            app(\App\Services\CollectibleService::class)->checkUser($this->user, true, ['posts_count']);
        } catch (\Throwable $exception) {
            report($exception);
        }

        if ($this->audience === 'public' && $this->channel_id && $this->published_at && $this->published_at->lte(now())) {
            app(\App\Services\CollectibleService::class)->checkCategoryPublication($this->user);
        }
    }

    protected $fillable = [
        'user_id', 'channel_id', 'advertisement_id', 'title', 'slug', 'excerpt', 'body',
        'cover_image', 'media', 'video_url', 'video_path', 'meta_description', 'content_source', 'location', 'tags', 'is_published',
        'published_at', 'views', 'is_adult', 'is_spam', 'ads_blocked', 'show_toc', 'quoted_post_id', 'is_panorama', 'audience',
        'is_draft', 'publication_announcement_pending', 'series_id', 'series_position', 'has_poll',
        'pinned_comment_id', 'is_pro_only', 'event_starts_at', 'event_ends_at', 'sound_post_id', 'ai_generated',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'media' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'pinned_at' => 'datetime',
            'is_adult' => 'boolean',
            'is_spam' => 'boolean',
            'ads_blocked' => 'boolean',
            'show_toc' => 'boolean',
            'is_panorama' => 'boolean',
            'is_draft' => 'boolean',
            'publication_announcement_pending' => 'boolean',
            'has_poll' => 'boolean',
            'ai_generated' => 'boolean',
            'series_position' => 'integer',
            'pinned_comment_id' => 'integer',
            'is_pro_only' => 'boolean',
            'sound_post_id' => 'integer',
            'allow_sound_reuse' => 'boolean',
            'event_starts_at' => 'datetime',
            'event_ends_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class)->withTrashed(); }
    public function channel(): BelongsTo { return $this->belongsTo(Channel::class); }
    public function advertisement(): BelongsTo { return $this->belongsTo(Advertisement::class); }
    public function comments(): HasMany { return $this->hasMany(Comment::class)->latest(); }
    public function reactions(): HasMany { return $this->hasMany(PostReaction::class); }
    public function reposts(): HasMany { return $this->hasMany(PostRepost::class); }
    public function quotedPost(): BelongsTo { return $this->belongsTo(self::class, 'quoted_post_id'); }
    public function poll(): \Illuminate\Database\Eloquent\Relations\HasOne { return $this->hasOne(PostPoll::class); }
    public function series(): BelongsTo { return $this->belongsTo(PostSeries::class, 'series_id'); }

    /** PRO'ya özel yazı: yazar, ortak yazar, yönetici ve PRO üyeler tamamını görür. */
    public function isProOnly(): bool
    {
        return (bool) ($this->attributes['is_pro_only'] ?? false);
    }

    public function proLockedFor(?User $viewer): bool
    {
        if (! $this->isProOnly()) return false;
        if ($viewer && ($viewer->isPro() || $this->canEdit($viewer))) return false;
        return true;
    }

    /** Etkinlik: başlangıcı olan yazı. live | upcoming | ended | null */
    public function eventState(): ?string
    {
        $start = $this->event_starts_at ?? null;
        if (! $start) return null;
        $end = $this->event_ends_at ?? $start->copy()->addHours(2);
        if (now()->lt($start)) return 'upcoming';
        return now()->lte($end) ? 'live' : 'ended';
    }

    public function visibleQuotedPost(): ?self
    {
        if (! $this->quoted_post_id) return null;
        $viewer = auth()->user();

        return $this->quotedPost()->published()->whereNull('advertisement_id')
            ->when(! $viewer?->show_adult_content, fn (Builder $query) => $query->where('is_adult', false))
            ->when($viewer, fn (Builder $query) => $query->whereNotIn('user_id', $viewer->blockedUsers()->select('users.id'))
                ->whereNotIn('user_id', $viewer->blockedByUsers()->select('users.id')))
            ->with('user')->first();
    }

    public function collaborators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_collaborators')
            ->withPivot(\App\Support\SchemaFeatures::has('post_collaborators', 'role') ? ['accepted_at', 'role'] : ['accepted_at'])
            ->withTimestamps();
    }

    public function coauthors(): BelongsToMany
    {
        return $this->collaborators()->wherePivotNotNull('accepted_at');
    }

    public function canEdit(?User $viewer): bool
    {
        if (!$viewer) return false;
        if ($viewer->is_admin || (int) $viewer->id === (int) $this->user_id) return true;
        return \App\Services\PostCollaboration::eligible($this) && $viewer->hasVerifiedEmail()
            && $this->user && !$this->user->trashed()
            && $this->coauthors()->where('users.id', $viewer->id)
                ->when(\App\Support\SchemaFeatures::has('post_collaborators', 'role'), fn ($q) => $q->where('post_collaborators.role', '<>', 'katki'))
                ->exists()
            && !\App\Services\PostCollaboration::blocked($this->user, $viewer);
    }

    public function canPin(?User $viewer): bool
    {
        if (! $viewer || ! $this->user_id || ! $this->user || $this->user->trashed()) {
            return false;
        }
        if (! $this->is_published || $this->is_spam || $this->advertisement_id
            || ($this->published_at && $this->published_at->isFuture())) {
            return false;
        }

        return $viewer->is_admin
            || in_array($viewer->editorial_role, ['moderator', 'editor', 'chief_editor'], true)
            || $this->canEdit($viewer);
    }

    public function tagRecords(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    public function bookmarkedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_bookmarks')->withTimestamps();
    }

    public function galleryImageUrls(): array
    {
        return array_values(array_unique($this->galleryImageMap()));
    }

    public function galleryImageMap(): array
    {
        $images = [];
        foreach ($this->media ?? [] as $original) {
            if (! is_string($original) || trim($original) === '') continue;
            if (filter_var($original, FILTER_VALIDATE_URL)) {
                if (in_array(parse_url($original, PHP_URL_SCHEME), ['http', 'https'], true)) $images[$original] = $original;
                continue;
            }
            $path = ltrim($original, '/');
            if (str_contains($path, '..')) continue;
            if (Str::startsWith($path, 'storage/')) $path = Str::after($path, 'storage/');
            if (Storage::disk('public')->exists($path)) $images[$original] = asset('storage/'.$path);
            elseif (is_file(public_path($path))) $images[$original] = asset($path);
        }

        return $images;
    }

    public function adultImageUrls(): array
    {
        $data = json_decode((string) $this->body, true);
        $images = $this->galleryImageMap();
        $urls = [];
        foreach (is_array($data['blocks'] ?? null) ? $data['blocks'] : [] as $block) {
            if (($block['type'] ?? null) !== 'postImage' || data_get($block, 'data.isAdult') !== true) continue;
            $path = data_get($block, 'data.path');
            if (is_string($path) && isset($images[$path])) $urls[] = $images[$path];
        }
        return array_values(array_unique($urls));
    }

    /** Author-provided descriptions keyed by the rendered image URL. */
    public function imageSeoDescriptions(): array
    {
        return $this->imageSeoValues('alt');
    }

    public function imageSeoCaptions(): array
    {
        return $this->imageSeoValues('caption');
    }

    public function coverSeoValue(string $key): string
    {
        if (! in_array($key, ['alt', 'caption'], true) || ! $this->cover_image) return '';
        $data = json_decode((string) $this->body, true);
        $meta = $data['coverSeo'] ?? null;
        if (! is_array($meta) || ($meta['path'] ?? null) !== $this->cover_image || ! is_string($meta[$key] ?? null)) return '';

        return self::normalizeImageAlt($meta[$key]);
    }

    private function imageSeoValues(string $key): array
    {
        $data = json_decode((string) $this->body, true);
        $images = $this->galleryImageMap();
        $descriptions = [];
        foreach (is_array($data['blocks'] ?? null) ? $data['blocks'] : [] as $block) {
            if (! is_array($block) || ($block['type'] ?? '') !== 'postImage') continue;
            $path = data_get($block, 'data.path');
            $value = data_get($block, 'data.'.$key);
            if (! is_string($path) || ! isset($images[$path]) || ! is_string($value)) continue;
            $value = self::normalizeImageAlt($value);
            if ($value !== '') $descriptions[$images[$path]] = $value;
        }
        if (($cover = $this->coverImageUrl()) && ($value = $this->coverSeoValue($key)) !== '') {
            $descriptions[$cover] = $value;
        }

        return $descriptions;
    }

    public static function normalizeImageAlt(string $value): string
    {
        $text = strip_tags(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        return \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', $text) ?? ''), 250, '');
    }

    public function imageAltText(string $url, array $descriptions): string
    {
        return $descriptions[$url] ?? self::normalizeImageAlt((string) $this->title);
    }

    /** Galeri görselleri için ayırt edilebilir alt metin: yazarın açıklaması yoksa "Başlık - görsel N". */
    public function galleryImageAltText(string $url, array $descriptions): string
    {
        if (isset($descriptions[$url])) return $descriptions[$url];

        $gallery = array_values(array_diff($this->galleryImageUrls(), [$this->coverImageUrl()]));
        $position = array_search($url, $gallery, true);
        $title = self::normalizeImageAlt((string) $this->title);

        return $position === false || count($gallery) < 2
            ? $title
            : \Illuminate\Support\Str::limit($title, 235, '').' - görsel '.($position + 1);
    }

    /** CLS'i önlemek için yerel görsellerin boyutları (uzaktaki görseller için null). */
    public function imageDimensions(string $url): ?array
    {
        return \Illuminate\Support\Facades\Cache::remember('post.imgdim.'.md5($url), now()->addDay(), function () use ($url) {
            $info = \App\Support\SocialPreviewImage::describe($url);

            return isset($info['width'], $info['height']) ? ['width' => $info['width'], 'height' => $info['height']] : null;
        });
    }

    public function socialPreviewImageUrl(): ?string
    {
        if ($this->is_adult) return null;
        if (($cover = $this->coverImageUrl()) && ! in_array($cover, $this->adultImageUrls(), true)) return $cover;

        $images = array_diff($this->galleryImageMap(), $this->adultImageUrls());
        if ($images === []) return null;

        // Respect the article's independent Editor.js image order, not upload order.
        $content = json_decode((string) $this->body, true);
        $blocks = is_array($content) && is_array($content['blocks'] ?? null)
            ? $content['blocks'] : [];
        foreach ($blocks as $block) {
            if (! is_array($block) || ($block['type'] ?? '') !== 'postImage') continue;
            $path = data_get($block, 'data.path');
            if (is_string($path) && isset($images[$path])) return $images[$path];
        }

        // Legacy gallery posts have no independent image blocks.
        return reset($images) ?: null;
    }

    public function coverImageUrl(): ?string
    {
        $coverImage = trim((string) $this->cover_image);
        if ($coverImage === '') return null;
        if (filter_var($coverImage, FILTER_VALIDATE_URL)) {
            return in_array(parse_url($coverImage, PHP_URL_SCHEME), ['http', 'https'], true) ? $coverImage : null;
        }
        $path = ltrim($coverImage, '/');
        if (str_contains($path, '..')) return null;
        if (Str::startsWith($path, 'storage/')) $path = Str::after($path, 'storage/');
        if (Storage::disk('public')->exists($path)) return asset('storage/'.$path);
        return is_file(public_path($path)) ? asset($path) : null;
    }

    /**
     * Publicly visible posts must be published and, when sponsored, backed by
     * an approved advertisement that is currently eligible for delivery.
     * This keeps pending/rejected/paused/expired/unpaid ads out of every
     * public feed, teaser, comment widget, tag list and channel query using
     * the published scope.
     */
    public function scopeVisibleTo(Builder $query, ?User $viewer): Builder
    {
        return $query->where(function (Builder $audience) use ($viewer): void {
            $audience->where('posts.audience', 'public');
            if (!$viewer) return;
            $audience->orWhere('posts.user_id', $viewer->id)
                ->orWhere(function (Builder $friends) use ($viewer): void {
                    $friends->where('posts.audience', 'friends')
                        ->whereIn('posts.user_id', $viewer->following()->select('users.id'))
                        ->whereIn('posts.user_id', $viewer->followers()->select('users.id'))
                        ->whereNotIn('posts.user_id', $viewer->blockedUsers()->select('users.id'))
                        ->whereNotIn('posts.user_id', $viewer->blockedByUsers()->select('users.id'));
                });
        });
    }

    // Direct links and interaction routes must enforce the same audience as the feed.
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)->visibleTo(auth()->user());
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->visibleTo(auth()->user())->where('is_published', true)
            ->where('is_spam', false)
            ->where(fn (Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->where(function (Builder $query): void {
                $query->whereNull('advertisement_id')
                    ->orWhereHas('advertisement', fn (Builder $advertisement) => $advertisement->deliverable());
            });
    }

    /** One reference per line; optional "Title | URL". Legacy text and URLs remain valid. */
    public function bibliography(?string $fallback = null): array
    {
        $raw = trim((string) $this->content_source);
        if ($raw === '') $raw = trim((string) $fallback);
        $references = [];
        foreach (preg_split('/\R/u', $raw) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') continue;
            $parts = explode('|', $line, 2);
            $candidate = trim(count($parts) === 2 ? $parts[1] : $parts[0]);
            $url = filter_var($candidate, FILTER_VALIDATE_URL)
                && in_array(strtolower((string) parse_url($candidate, PHP_URL_SCHEME)), ['http', 'https'], true)
                && ! preg_match('/[\x00-\x20\x7f\\\\]/', $candidate) ? $candidate : null;
            $host = $url ? preg_replace('/^www\./i', '', (string) parse_url($url, PHP_URL_HOST)) : null;
            $label = $url ? (count($parts) === 2 && trim($parts[0]) !== '' ? trim($parts[0]) : $host) : $line;
            $key = $url ?? $line;
            if (! isset($references[$key])) $references[$key] = ['label' => $label, 'url' => $url, 'host' => $host];
        }
        return array_values($references);
    }

    /** Herkesin görebildiği (yayında, spam değil, zamanı gelmiş) yazı mı? */
    public function isLive(): bool
    {
        return $this->is_published && ! $this->is_spam && ! $this->is_draft
            && (! $this->published_at || ! $this->published_at->isFuture());
    }

    /** Yazarın ileri bir tarihe zamanladığı, henüz yayına girmemiş yazı. */
    public function isScheduled(): bool
    {
        return $this->is_published && ! $this->is_spam && ! $this->is_draft
            && $this->published_at && $this->published_at->isFuture();
    }

    /** Taslaklar ve zamanlanmış yazılar: yalnız yazar (ve düzenleyebilenler) önizleyebilir. */
    public function isPendingPublication(): bool
    {
        return $this->is_draft || $this->isScheduled();
    }

    public function scopeDraftsAndScheduledFor(Builder $query, User $user): Builder
    {
        return $query->where('posts.user_id', $user->id)->where('is_spam', false)
            ->where(fn (Builder $pending) => $pending->where('is_draft', true)
                ->orWhere(fn (Builder $scheduled) => $scheduled->where('is_published', true)->where('published_at', '>', now())));
    }

    public function getRouteKeyName(): string { return 'slug'; }
}
