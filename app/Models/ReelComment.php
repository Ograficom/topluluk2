<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class ReelComment extends Model
{
    /** Videolu yanıtların durduğu klasör (public disk). */
    public const VIDEO_DIR = 'reels/yorum';

    protected $fillable = ['reel_id', 'user_id', 'parent_id', 'body', 'video_path'];

    protected function casts(): array
    {
        return ['pinned_at' => 'datetime'];
    }

    public function reel(): BelongsTo
    {
        return $this->belongsTo(Reel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(ReelCommentLike::class);
    }

    public function videoUrl(): ?string
    {
        return $this->video_path ? asset('storage/'.$this->video_path) : null;
    }

    public function canBeDeletedBy(?User $user): bool
    {
        return $user !== null && ($user->is_admin || $user->id === $this->user_id);
    }

    /** Yorumu yanıtları ve videolarıyla birlikte siler. */
    public function remove(): void
    {
        $files = $this->replies()->pluck('video_path')->push($this->video_path)->filter()->all();
        $this->replies()->delete();
        $this->delete();
        if ($files !== []) Storage::disk('public')->delete($files);
    }

    /** Reels, kanal ya da üye silinince sahipsiz kalan video dosyalarını temizler. */
    public static function pruneVideos(): int
    {
        $disk = Storage::disk('public');
        $old = array_filter($disk->files(self::VIDEO_DIR), fn (string $file) => $disk->lastModified($file) < now()->subDay()->getTimestamp());
        $orphans = array_diff($old, self::query()->whereNotNull('video_path')->pluck('video_path')->all());
        if ($orphans !== []) $disk->delete($orphans);

        return count($orphans);
    }
}
