<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class PostViewTestSimulator
{
    public const BATCH_SIZE = 100;

    public function eligible()
    {
        // Explicitly exclude ads and non-public, unpublished or moderated content.
        return Post::query()->where('is_published', true)->where('is_spam', false)
            ->where('audience', 'public')->whereNull('advertisement_id')
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function run(bool $manual = false): int
    {
        if (!Schema::hasTable('post_view_test_settings') || !Schema::hasTable('post_view_test_counts')) return 0;

        return DB::transaction(function () use ($manual): int {
            $settings = DB::table('post_view_test_settings')->where('id', 1)->lockForUpdate()->first();
            if (!$settings || (!$manual && (!$settings->enabled || ($settings->next_run_at && now()->lt($settings->next_run_at))))) return 0;

            $query = $this->eligible();
            if ($settings->target === 'selected') {
                $query->whereIn('id', json_decode($settings->post_ids ?? '[]', true) ?: []);
            }
            $ids = (clone $query)->where('id', '>', $settings->cursor)->orderBy('id')->limit(self::BATCH_SIZE)->pluck('id');
            if ($ids->isEmpty() && $settings->cursor) {
                $ids = $query->orderBy('id')->limit(self::BATCH_SIZE)->pluck('id');
            }

            $now = now();
            foreach ($ids as $id) {
                $delta = random_int((int) $settings->minimum, (int) $settings->maximum);
                DB::table('post_view_test_counts')->insertOrIgnore(['post_id' => $id, 'simulated_views' => 0, 'updated_at' => $now]);
                DB::table('post_view_test_counts')->where('post_id', $id)->increment('simulated_views', $delta, ['updated_at' => $now]);
            }
            DB::table('post_view_test_settings')->where('id', 1)->update([
                'cursor' => $ids->count() < self::BATCH_SIZE ? 0 : (int) $ids->last(),
                'last_run_at' => $now,
                'next_run_at' => $now->copy()->addMinutes((int) $settings->interval_minutes),
            ]);
            return $ids->count();
        }, 3);
    }
}
