<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AdvertisementEvent extends Model
{
    protected $fillable = [
        'advertisement_id',
        'user_id',
        'visitor_token',
        'event_type',
        'seconds',
        'referrer_host',
    ];

    public static function record(Advertisement $advertisement, Request $request, string $type, int $seconds = 0): ?self
    {
        if (! Schema::hasTable('advertisement_events')) {
            return null;
        }

        $visitorToken = hash('sha256', $request->session()->getId());
        $userId = $request->user()?->id;

        if ($request->user()?->is($advertisement->user) || $request->user()?->is_admin) {
            return null;
        }

        return DB::transaction(function () use ($advertisement, $request, $type, $seconds, $visitorToken, $userId): ?self {
            // Serialize counters for this advertisement and avoid firing creative-save observers
            // when recording statistics. An impression must not rewrite the linked post.
            $locked = Advertisement::query()->whereKey($advertisement->id)->lockForUpdate()->first();
            if (! $locked) {
                return null;
            }

            if ($type === 'impression' && self::query()
                ->where('advertisement_id', $locked->id)
                ->where('visitor_token', $visitorToken)
                ->where('event_type', 'impression')
                ->where('created_at', '>=', now()->startOfDay())
                ->exists()) {
                return null;
            }

            $event = self::query()->create([
                'advertisement_id' => $locked->id,
                'user_id' => $userId,
                'visitor_token' => $visitorToken,
                'event_type' => $type,
                'seconds' => min(max($seconds, 0), 65535),
                'referrer_host' => $request->headers->has('referer')
                    ? parse_url((string) $request->headers->get('referer'), PHP_URL_HOST)
                    : null,
            ]);

            if (in_array($type, ['impression', 'click'], true)) {
                DB::table('advertisements')->where('id', $locked->id)->increment($type === 'impression' ? 'impressions' : 'clicks');
            }

            return $event;
        }, 3);
    }

    public function advertisement(): BelongsTo
    {
        return $this->belongsTo(Advertisement::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
