<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** İstatistiklerim: yazarın kendi yazılarının görüntülenme, okunma, kaynak ve etkileşim özetleri. */
class AuthorStatisticsController extends Controller
{
    public const RANGES = [7, 30, 90];

    public function index(Request $request): View
    {
        $user = $request->user();
        $days = in_array((int) $request->query('gun'), self::RANGES, true) ? (int) $request->query('gun') : 30;
        $timezone = $user->timezone ?: config('app.timezone');
        $end = now()->toDateString();
        $start = now()->subDays($days - 1)->toDateString();
        $previousStart = now()->subDays(($days * 2) - 1)->toDateString();
        $previousEnd = now()->subDays($days)->toDateString();

        $postIds = Post::query()->where('user_id', $user->id)->where('is_spam', false)->where('is_draft', false)
            ->where('is_published', true)->whereNull('advertisement_id')->pluck('id');

        $daily = DB::table('post_daily_stats')->whereIn('post_id', $postIds)->whereBetween('date', [$start, $end])
            ->selectRaw('date, SUM(views) as views, SUM(completed_reads) as completed_reads')
            ->groupBy('date')->get()->keyBy(fn ($row) => Carbon::parse($row->date)->toDateString());
        $series = [];
        for ($day = Carbon::parse($start); $day->lte(Carbon::parse($end)); $day->addDay()) {
            $key = $day->toDateString();
            $series[] = [
                'date' => $key,
                'label' => $day->copy()->locale('tr')->translatedFormat('j M'),
                'views' => (int) ($daily[$key]->views ?? 0),
                'reads' => (int) ($daily[$key]->completed_reads ?? 0),
            ];
        }

        $totals = DB::table('post_daily_stats')->whereIn('post_id', $postIds)->whereBetween('date', [$start, $end])
            ->selectRaw('COALESCE(SUM(views),0) as views, COALESCE(SUM(completed_reads),0) as completed_reads, COALESCE(SUM(src_direct),0) as src_direct, COALESCE(SUM(src_search),0) as src_search, COALESCE(SUM(src_social),0) as src_social, COALESCE(SUM(src_internal),0) as src_internal, COALESCE(SUM(src_other),0) as src_other')
            ->first();
        $previousViews = (int) DB::table('post_daily_stats')->whereIn('post_id', $postIds)->whereBetween('date', [$previousStart, $previousEnd])->sum('views');

        $periodStart = Carbon::parse($start, config('app.timezone'))->startOfDay();
        $reactions = $postIds->isEmpty() ? 0 : DB::table('post_reactions')->whereIn('post_id', $postIds)->where('created_at', '>=', $periodStart)->count();
        $comments = $postIds->isEmpty() ? 0 : DB::table('comments')->whereIn('post_id', $postIds)->where('is_spam', false)->where('created_at', '>=', $periodStart)->count();
        $bookmarks = $postIds->isEmpty() ? 0 : DB::table('post_bookmarks')->whereIn('post_id', $postIds)->where('created_at', '>=', $periodStart)->count();
        $newFollowers = DB::table('user_follows')->where('following_id', $user->id)->where('created_at', '>=', $periodStart)->count();

        $periodViews = DB::table('post_daily_stats')->whereIn('post_id', $postIds)->whereBetween('date', [$start, $end])
            ->selectRaw('post_id, SUM(views) as views, SUM(completed_reads) as completed_reads')->groupBy('post_id')->get()->keyBy('post_id');
        $posts = Post::query()->whereIn('id', $postIds)
            ->withCount([
                'comments' => fn (Builder $query) => $query->where('is_spam', false),
                'reactions',
                'bookmarkedBy as bookmarks_count',
            ])
            ->get(['id', 'title', 'slug', 'views', 'published_at', 'is_published', 'is_draft', 'is_spam', 'user_id'])
            ->each(function (Post $post) use ($periodViews): void {
                $post->setAttribute('period_views', (int) ($periodViews[$post->id]->views ?? 0));
                $post->setAttribute('period_reads', (int) ($periodViews[$post->id]->completed_reads ?? 0));
            })
            ->sortByDesc(fn (Post $post) => [$post->period_views, $post->views])
            ->take(25)->values();

        $sources = collect([
            'direct' => ['Doğrudan', 'Adres çubuğu, yer imi, uygulama', 'mouse-pointer-click'],
            'search' => ['Arama motorları', 'Google, Bing, Yandex…', 'search'],
            'social' => ['Sosyal medya', 'X, Facebook, Instagram, WhatsApp…', 'share-2'],
            'internal' => ['OgraFi içinden', 'Akış, profil, etiket ve kanal sayfaları', 'house'],
            'other' => ['Diğer siteler', 'Başka sitelerdeki bağlantılar', 'external-link'],
        ])->map(fn ($meta, $key) => ['label' => $meta[0], 'hint' => $meta[1], 'icon' => $meta[2], 'count' => (int) ($totals->{'src_'.$key} ?? 0)]);

        $trackingSince = DB::table('post_daily_stats')->whereIn('post_id', $postIds)->min('date');

        return view('statistics.author', [
            'days' => $days,
            'ranges' => self::RANGES,
            'series' => $series,
            'maxDaily' => max(1, collect($series)->max('views')),
            'periodViews' => (int) $totals->views,
            'periodReads' => (int) $totals->completed_reads,
            'previousViews' => $previousViews,
            'totalViews' => (int) Post::query()->whereIn('id', $postIds)->sum('views'),
            'postCount' => $postIds->count(),
            'followers' => $user->followers()->count(),
            'newFollowers' => $newFollowers,
            'reactions' => $reactions,
            'comments' => $comments,
            'bookmarks' => $bookmarks,
            'sources' => $sources,
            'sourceTotal' => max(1, $sources->sum('count')),
            'posts' => $posts,
            'trackingSince' => $trackingSince ? Carbon::parse($trackingSince)->locale('tr')->translatedFormat('j F Y') : null,
            'timezone' => $timezone,
        ]);
    }
}
