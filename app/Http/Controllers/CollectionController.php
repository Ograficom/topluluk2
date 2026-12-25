<?php

namespace App\Http\Controllers;

use App\Models\ReputationSetting;
use App\Models\User;
use App\Services\CollectibleService;
use App\Services\ReputationService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Koleksiyon sayfası (dtf.ru/collectibles gibi): /koleksiyon giriş yapan üyenin, /@kullanici/koleksiyon bir üyenin
 * rozetleri. Misafire katalog gösterilir. Başarılar koleksiyon kataloğundan (CollectibleService), altında itibar
 * ayarlarındaki ödül rozetleri (puanla ya da görevle kazanılanlar).
 */
class CollectionController extends Controller
{
    public function index(Request $request, CollectibleService $collectibles): View
    {
        return $this->render($request, $request->user(), $collectibles);
    }

    public function show(Request $request, string $identifier, CollectibleService $collectibles): View
    {
        $user = User::query()->where('username', $identifier)->first();
        if (! $user && ctype_digit($identifier)) {
            $user = User::query()->find($identifier);
        }
        abort_if(! $user, 404);

        $viewer = $request->user();
        if ($viewer && $viewer->isNot($user)) {
            abort_if(
                $viewer->blockedUsers()->whereKey($user->id)->exists()
                    || $viewer->blockedByUsers()->whereKey($user->id)->exists(),
                404,
            );
        }

        return $this->render($request, $user, $collectibles);
    }

    private function render(Request $request, ?User $owner, CollectibleService $collectibles): View
    {
        abort_unless(view()->exists('collection.index') && CollectibleService::ready(), 404);

        $items = $collectibles->collectionFor($owner);
        $rewards = $this->rewardBadges($owner);

        return view('collection.index', [
            'owner' => $owner,
            'isMine' => $owner && $request->user()?->is($owner),
            'items' => $owner ? $items->where('owned', true)->values() : $items,
            'rewards' => $owner ? $rewards->where('owned', true)->values() : $rewards,
            'ownedCount' => $items->where('owned', true)->count() + $rewards->where('owned', true)->count(),
            'totalCount' => $items->count() + $rewards->count(),
        ]);
    }

    /**
     * İtibar ayarlarındaki ödül rozetleri; profildeki gibi puan eşiğine ulaşılınca ya da görev tamamlanınca kazanılır.
     *
     * @return Collection<int, array{badge: array, owned: bool}>
     */
    private function rewardBadges(?User $owner): Collection
    {
        $badges = collect(ReputationSetting::current()->reward_badges ?? [])
            ->filter(fn ($badge) => is_array($badge) && filled($badge['name'] ?? null))
            ->values();
        if ($badges->isEmpty()) {
            return collect();
        }

        $earned = collect();
        if ($owner) {
            $score = app(ReputationService::class)->score($owner);
            $earned = $badges->filter(fn (array $badge) => ReputationSetting::badgeEarnedByScore($badge, $score))->pluck('name');
            if (Schema::hasTable('task_completions')) {
                $earned = $earned->merge($owner->taskCompletions()->whereNotNull('badge')->get()
                    ->pluck('badge')->filter(fn ($badge) => is_array($badge) && filled($badge['name'] ?? null))->pluck('name'));
            }
        }

        return $badges->map(fn (array $badge) => ['badge' => $badge, 'owned' => $earned->contains($badge['name'])]);
    }
}
