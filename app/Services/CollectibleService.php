<?php

namespace App\Services;

use App\Models\Collectible;
use App\Models\CommentReaction;
use App\Models\Post;
use App\Models\PostReaction;
use Illuminate\Database\Eloquent\Builder;
use App\Models\ReputationSetting;
use App\Models\User;
use App\Models\UserCollectible;
use App\Notifications\SiteActivityNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Koleksiyon rozetlerini dağıtır (dtf.ru/collectibles gibi).
 *
 * - Yıl ve seri rozetleri: üye gün içinde siteye ilk girdiğinde (UpdateLastSeenAt) ve her gece (koleksiyon:dagit).
 *   Seri, task_activity_days'teki ardışık giriş günlerinin en uzunudur; bir kez kazanılan rozet kalır.
 * - Ayın yazarları ve yorumcuları: her gece, biten ay için bir kez. Sıra, ay içinde yazılara (yorumlara) bırakılan
 *   tepki sayısıyla belirlenir; üyenin kendi tepkileri, reklam yazıları ve spam sayılmaz. Her üye o ay sırasına uyan
 *   tek rozeti alır (1. ayın yazarı, 2-10 ilk 10, 11-20 ilk 20); panelden eşik eklenirse kendiliğinden yerleşir.
 *   İtibar ayarlarında şirket hesapları muafsa sıralamaya da girmez.
 * Yeni rozet sitenin bildirimlerine "duyuru" olarak düşer (e-posta gönderilmez).
 */
class CollectibleService
{
    public const TIMEZONE = 'Europe/Istanbul';

    private static ?bool $ready = null;

    /** Göç çalışmadan (tablolar yokken) hiçbir şey yapılmaz. */
    public static function ready(): bool
    {
        if (self::$ready !== true) {
            self::$ready = Schema::hasTable('collectibles') && Schema::hasTable('user_collectibles');
        }

        return self::$ready;
    }

    /** @return Collection<int, Collectible> yayındaki rozetler, panel sırasıyla */
    public function catalogue(): Collection
    {
        return Collectible::query()->active()->ordered()->get();
    }

    /** Oturum başına günde bir kez: üyenin yıl ve seri rozetlerine bakar. İstek hiçbir koşulda bozulmaz. */
    public function checkOncePerDay(User $user, Request $request): void
    {
        if (! self::ready()) {
            return;
        }

        $today = now(self::TIMEZONE)->toDateString();
        $session = $request->hasSession() ? $request->session() : null;
        if ($session && $session->get('r6_koleksiyon_gunu') === $today) {
            return;
        }
        $session?->put('r6_koleksiyon_gunu', $today);

        try {
            $this->checkUser($user);
        } catch (Throwable $exception) {
            Log::warning('Koleksiyon kontrolü yapılamadı.', ['user_id' => $user->id, 'exception' => $exception->getMessage()]);
        }
    }

    /** @return Collection<int, Collectible> üyeye yeni verilen yıl ve seri rozetleri */
    public function checkUser(User $user, bool $notify = true, ?array $onlyRules = null): Collection
    {
        if (! self::ready()) {
            return collect();
        }

        $autoRules = ['years', 'streak', 'category_streak', 'posts_count', 'followers_count'];
        $rules = $this->catalogue()->whereIn('rule', array_intersect($autoRules, $onlyRules ?? $autoRules));
        if ($rules->isEmpty()) {
            return collect();
        }

        $owned = UserCollectible::query()->where('user_id', $user->id)->pluck('collectible_id')->map(fn ($id) => (int) $id)->all();
        $streak = null;
        $categoryStreak = null;
        $postCount = null;
        $followerCount = null;
        $new = collect();
        foreach ($rules as $collectible) {
            if (in_array((int) $collectible->id, $owned, true)) {
                continue;
            }
            $threshold = max(1, (int) $collectible->threshold);
            $earned = match ($collectible->rule) {
                'years' => $user->created_at !== null && $user->created_at->lte(now()->subYearsNoOverflow($threshold)),
                'streak' => ($streak ??= $this->bestStreak($user)) >= $threshold,
                'category_streak' => ($categoryStreak ??= $this->hasCategoryStreak($user)),
                'posts_count' => ($postCount ??= $this->publishedPostCount($user)) >= $threshold,
                'followers_count' => ($followerCount ??= $user->followers()->count()) >= $threshold,
                default => false,
            };
            if ($earned && $this->give($user, $collectible)) {
                $new->push($collectible);
            }
        }

        if ($notify) {
            $this->notify($user, $new);
        }

        return $new->values();
    }

    /** Herkese açık, yayında, özgün (alıntı ve reklam olmayan) yazı sayısı. */
    public function publishedPostCount(User $user): int
    {
        return \App\Models\Post::query()->published()->where('user_id', $user->id)
            ->whereNull('advertisement_id')->whereNull('quoted_post_id')->count();
    }

    /** Publication hook: check only the category badge, without interrupting publication. */
    public function checkCategoryPublication(User $user): void
    {
        try {
            $this->checkUser($user, true, ['category_streak']);
        } catch (Throwable $exception) {
            Log::warning('Kategori serisi kontrolü yapılamadı.', ['user_id' => $user->id, 'exception' => $exception->getMessage()]);
        }
    }

    private function eligibleCategoryPosts(): Builder
    {
        return Post::query()
            ->where('is_published', true)
            ->where('is_spam', false)
            ->where('audience', 'public')
            ->whereNull('advertisement_id')
            ->whereNull('quoted_post_id')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /** A different (or missing) category breaks the run; excluded posts never count. */
    public function hasCategoryStreak(User $user): bool
    {
        $previous = null;
        $run = 0;
        foreach ($this->eligibleCategoryPosts()->where('user_id', $user->id)
            ->orderBy('published_at')->orderBy('id')->cursor() as $post) {
            $category = $post->channel_id === null ? null : (int) $post->channel_id;
            $run = $category === null ? 0 : ($category === $previous ? $run + 1 : 1);
            $previous = $category;
            if ($run >= Collectible::CATEGORY_STREAK_THRESHOLD) {
                return true;
            }
        }

        return false;
    }

    /** Üyenin en uzun ardışık giriş serisi (gün). */
    public function bestStreak(User $user): int
    {
        if (! Schema::hasTable('task_activity_days')) {
            return 0;
        }

        $days = DB::table('task_activity_days')
            ->where('user_id', $user->id)
            ->where('activity', 'login_streak')
            ->orderBy('day')
            ->pluck('day');
        $best = 0;
        $run = 0;
        $previous = null;
        foreach ($days as $day) {
            $date = Carbon::parse($day)->startOfDay();
            if ($previous && $previous->equalTo($date)) {
                continue;
            }
            $run = $previous && $previous->copy()->addDay()->equalTo($date) ? $run + 1 : 1;
            $best = max($best, $run);
            $previous = $date;
        }

        return $best;
    }

    /** Rozeti verir; üyede zaten varsa (aynı ay için) bir şey yapmaz. */
    public function give(User $user, Collectible $collectible, string $period = '', ?int $rank = null): bool
    {
        $now = now();

        return DB::table('user_collectibles')->insertOrIgnore([
            'user_id' => $user->id,
            'collectible_id' => $collectible->id,
            'period' => $period,
            'rank' => $rank,
            'awarded_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]) > 0;
    }

    /**
     * Biten bir ayın (2026-11, İstanbul saatiyle) yazar ve yorumcu sıralamasına göre rozet verir. Bir kural için o
     * aya rozet verilmişse yeniden sıralanmaz: ay bittikten sonra silinen tepkiler ikinci bir rozet doğurmaz.
     *
     * @return int verilen rozet sayısı
     */
    public function awardMonth(string $month, bool $notify = true): int
    {
        if (! self::ready() || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            return 0;
        }

        $start = Carbon::createFromFormat('!Y-m', $month, self::TIMEZONE);
        $end = $start->copy()->addMonthNoOverflow();
        if ($end->isFuture()) {
            return 0;
        }

        $given = 0;
        foreach (Collectible::MONTHLY_RULES as $rule) {
            $tiers = $this->catalogue()->where('rule', $rule)->sortBy(fn (Collectible $c) => max(1, $c->threshold))->values();
            if ($tiers->isEmpty()) {
                continue;
            }
            $alreadyAwarded = UserCollectible::query()
                ->where('period', $month)
                ->whereIn('collectible_id', Collectible::query()->where('rule', $rule)->select('id'))
                ->exists();
            if ($alreadyAwarded) {
                continue;
            }

            $limit = max(1, (int) $tiers->max('threshold'));
            $from = $start->copy()->utc();
            $to = $end->copy()->utc();
            $ranking = $rule === 'top_authors' ? $this->authorRanking($from, $to, $limit) : $this->commenterRanking($from, $to, $limit);
            $users = User::query()->whereIn('id', $ranking->keys())->get()->keyBy('id');
            $rank = 0;
            foreach ($ranking as $userId => $score) {
                $rank++;
                $collectible = $tiers->first(fn (Collectible $c) => max(1, $c->threshold) >= $rank);
                $user = $users->get($userId);
                if (! $collectible || ! $user) {
                    continue;
                }
                if ($this->give($user, $collectible, $month, $rank)) {
                    $given++;
                    if ($notify) {
                        $this->notify($user, collect([$collectible]), $start->locale('tr')->isoFormat('MMMM YYYY').' sıralamasında '.$rank.'. oldun.');
                    }
                }
            }
        }

        return $given;
    }

    /** @return Collection<int, int> üye kimliği => yazılarına ay içinde bırakılan tepki, çoktan aza */
    public function authorRanking(Carbon $from, Carbon $to, int $limit): Collection
    {
        return PostReaction::query()
            ->join('posts', 'posts.id', '=', 'post_reactions.post_id')
            ->join('users', 'users.id', '=', 'posts.user_id')
            ->where('post_reactions.type', PostReaction::LIKE)
            ->whereColumn('post_reactions.user_id', '!=', 'posts.user_id')
            ->whereNull('posts.advertisement_id')
            ->where('posts.is_published', true)
            ->where('posts.is_spam', false)
            ->where('post_reactions.created_at', '>=', $from)
            ->where('post_reactions.created_at', '<', $to)
            ->whereNull('users.deleted_at')
            ->when($this->excludeCompanies(), fn ($query) => $query->where('users.is_company', false))
            ->groupBy('posts.user_id')
            ->selectRaw('posts.user_id as ranked_user_id, COUNT(*) as score')
            ->orderByDesc('score')
            ->orderBy('posts.user_id')
            ->limit($limit)
            ->pluck('score', 'ranked_user_id')
            ->map(fn ($score) => (int) $score);
    }

    /** @return Collection<int, int> üye kimliği => yorumlarına ay içinde bırakılan tepki, çoktan aza */
    public function commenterRanking(Carbon $from, Carbon $to, int $limit): Collection
    {
        return CommentReaction::query()
            ->join('comments', 'comments.id', '=', 'comment_reactions.comment_id')
            ->join('users', 'users.id', '=', 'comments.user_id')
            ->whereColumn('comment_reactions.user_id', '!=', 'comments.user_id')
            ->where('comments.is_spam', false)
            ->where('comment_reactions.created_at', '>=', $from)
            ->where('comment_reactions.created_at', '<', $to)
            ->whereNull('users.deleted_at')
            ->when($this->excludeCompanies(), fn ($query) => $query->where('users.is_company', false))
            ->groupBy('comments.user_id')
            ->selectRaw('comments.user_id as ranked_user_id, COUNT(*) as score')
            ->orderByDesc('score')
            ->orderBy('comments.user_id')
            ->limit($limit)
            ->pluck('score', 'ranked_user_id')
            ->map(fn ($score) => (int) $score);
    }

    /**
     * Gece dağıtımı: hak eden herkese yıl rozetini sessizce verir (siteye uzun süredir girmeyenler de alır) ve
     * dün ya da bugün siteye giren üyelerin seri rozetlerine bakar.
     *
     * @return int verilen rozet sayısı
     */
    public function sweep(): int
    {
        if (! self::ready()) {
            return 0;
        }

        $given = 0;
        foreach ($this->catalogue()->where('rule', 'years') as $collectible) {
            User::query()
                ->where('created_at', '<=', now()->subYearsNoOverflow(max(1, (int) $collectible->threshold)))
                ->whereNotExists(fn ($query) => $query->selectRaw('1')
                    ->from('user_collectibles')
                    ->whereColumn('user_collectibles.user_id', 'users.id')
                    ->where('user_collectibles.collectible_id', $collectible->id))
                ->select('id')
                ->chunkById(500, function ($users) use ($collectible, &$given): void {
                    $now = now();
                    $given += DB::table('user_collectibles')->insertOrIgnore($users->map(fn (User $user) => [
                        'user_id' => $user->id,
                        'collectible_id' => $collectible->id,
                        'period' => '',
                        'rank' => null,
                        'awarded_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all());
                });
        }

        if (Schema::hasTable('task_activity_days')) {
            $since = now(self::TIMEZONE)->subDay()->toDateString();
            $active = DB::table('task_activity_days')
                ->where('activity', 'login_streak')
                ->where('day', '>=', $since)
                ->distinct()
                ->pluck('user_id');
            User::query()->whereIn('id', $active)->each(function (User $user) use (&$given): void {
                $given += $this->checkUser($user)->count();
            });
        }

        // Backfill existing members when an administrator creates a category badge.
        $categoryBadges = $this->catalogue()->where('rule', 'category_streak')->pluck('id');
        if ($categoryBadges->isNotEmpty()) {
            $candidates = $this->eligibleCategoryPosts()->whereNotNull('channel_id')
                ->select('user_id')->groupBy('user_id')
                ->havingRaw('COUNT(*) >= ?', [Collectible::CATEGORY_STREAK_THRESHOLD]);
            $fullyAwarded = UserCollectible::query()->whereIn('collectible_id', $categoryBadges)
                ->select('user_id')->groupBy('user_id')
                ->havingRaw('COUNT(DISTINCT collectible_id) >= ?', [$categoryBadges->count()]);
            User::query()->whereIn('id', $candidates)->whereNotIn('id', $fullyAwarded)
                ->eachById(function (User $user) use (&$given): void {
                    $given += $this->checkUser($user, true, ['category_streak'])->count();
                });
        }

        // Yazı ve takipçi sayısı rozetleri: yönetici yeni rozet eklediğinde eski üyelere de verilir.
        foreach (['posts_count', 'followers_count'] as $countRule) {
            $badges = $this->catalogue()->where('rule', $countRule);
            if ($badges->isEmpty()) continue;
            $minimum = max(1, (int) $badges->min('threshold'));
            $candidates = $countRule === 'posts_count'
                ? \App\Models\Post::query()->published()->whereNull('advertisement_id')->whereNull('quoted_post_id')
                    ->select('user_id')->groupBy('user_id')->havingRaw('COUNT(*) >= ?', [$minimum])
                : DB::table('user_follows')->select('following_id')->groupBy('following_id')->havingRaw('COUNT(*) >= ?', [$minimum]);
            $fully = UserCollectible::query()->whereIn('collectible_id', $badges->pluck('id'))
                ->select('user_id')->groupBy('user_id')->havingRaw('COUNT(DISTINCT collectible_id) >= ?', [$badges->count()]);
            User::query()->whereIn('id', $candidates)->whereNotIn('id', $fully)
                ->eachById(function (User $user) use (&$given, $countRule): void {
                    $given += $this->checkUser($user, true, [$countRule])->count();
                });
        }

        return $given;
    }

    /** Biten ayın sıralaması ve gece dağıtımı birlikte (koleksiyon:dagit ve paneldeki "Şimdi dağıt"). */
    public function distribute(?string $month = null): array
    {
        $month ??= now(self::TIMEZONE)->subMonthNoOverflow()->format('Y-m');

        return ['month' => $month, 'monthly' => $this->awardMonth($month), 'other' => $this->sweep()];
    }

    /**
     * Profildeki rozet satırı için kazanılan rozetler, katalog sırasıyla; ReputationSetting'deki ödül rozetleriyle
     * aynı biçimde (ad, açıklama, public diskteki görsel).
     */
    public function profileBadges(User $user): Collection
    {
        if (! self::ready()) {
            return collect();
        }

        return Collectible::query()->active()->ordered()
            ->whereIn('id', UserCollectible::query()->where('user_id', $user->id)->select('collectible_id'))
            ->get()
            ->map(fn (Collectible $collectible): array => [
                'name' => $collectible->name,
                'description' => $collectible->description,
                'image' => $collectible->image,
                'collectible' => true,
            ])
            ->values();
    }

    /**
     * Koleksiyon sayfası: yayındaki rozetler ve üyenin kazandıkları (kaç kez, son ne zaman, hangi aylarda).
     *
     * @return Collection<int, array{collectible: Collectible, owned: bool, count: int, last: ?Carbon, periods: array<int, string>}>
     */
    public function collectionFor(?User $user): Collection
    {
        if (! self::ready()) {
            return collect();
        }

        $owned = $user
            ? UserCollectible::query()->where('user_id', $user->id)->orderBy('period')->get()->groupBy('collectible_id')
            : collect();

        return $this->catalogue()->map(function (Collectible $collectible) use ($owned): array {
            $rows = $owned->get($collectible->id, collect());

            return [
                'collectible' => $collectible,
                'owned' => $rows->isNotEmpty(),
                'count' => $rows->count(),
                'last' => $rows->max('awarded_at'),
                'periods' => $rows->pluck('period')->filter()->values()->all(),
            ];
        });
    }

    private function excludeCompanies(): bool
    {
        return (bool) ReputationSetting::current()->exclude_company_accounts;
    }

    /** Sitenin bildirimlerine (zil ve canlı akış) düşer; e-posta ve telefon bildirimi gönderilmez. */
    private function notify(User $user, Collection $collectibles, ?string $detail = null): void
    {
        if ($collectibles->isEmpty()) {
            return;
        }

        $title = $collectibles->count() === 1
            ? 'Yeni rozet: '.$collectibles->first()->name
            : $collectibles->count().' yeni rozet';
        $message = $collectibles->count() === 1
            ? trim(($detail ? $detail.' ' : '').'Rozet koleksiyonuna eklendi.')
            : $collectibles->pluck('name')->join(', ', ' ve ').' koleksiyonuna eklendi.';

        try {
            $notification = new SiteActivityNotification($title, $message, route('collection.index'), null, 'announcements');
            $notification->id = (string) Str::uuid();
            foreach (array_diff($notification->via($user), ['mail']) as $channel) {
                Notification::sendNow($user, $notification, [$channel]);
            }
        } catch (Throwable $exception) {
            Log::warning('Koleksiyon bildirimi gönderilemedi.', ['user_id' => $user->id, 'exception' => $exception->getMessage()]);
        }
    }
}
