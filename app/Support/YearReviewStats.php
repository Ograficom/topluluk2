<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * 2026 yıl özeti sayfasının gerçek rakamları (veritabanından; uydurma yok). Topluluk rakamları 1 saat, kişisel
 * rakamlar 10 dakika önbellekte. Bir sorgu hata verirse o rakam gösterilmez, sayfa bozulmaz.
 */
final class YearReviewStats
{
    public const YEAR = 2026;

    private static function range(): array
    {
        $start = CarbonImmutable::create(self::YEAR, 1, 1, 0, 0, 0, 'Europe/Istanbul')->utc();

        return [$start, $start->addYear()];
    }

    /** Aylara göre sayım ya da toplam (Türkiye saatiyle; $isDate ise gün sütunu, saat kaydırması yok); 12 elemanlı dizi. */
    private static function monthly($query, string $column, ?string $sum = null, bool $isDate = false): array
    {
        $months = array_fill(0, 12, 0);
        $driver = DB::connection()->getDriverName();
        $expr = $isDate
            ? match ($driver) {
                'mysql', 'mariadb' => "MONTH($column)",
                'pgsql' => "EXTRACT(MONTH FROM $column)",
                default => "CAST(strftime('%m', $column) AS INTEGER)",
            }
            : match ($driver) {
                'mysql', 'mariadb' => "MONTH(CONVERT_TZ($column, '+00:00', '+03:00'))",
                'pgsql' => "EXTRACT(MONTH FROM ($column + INTERVAL '3 hours'))",
                default => "CAST(strftime('%m', datetime($column, '+3 hours')) AS INTEGER)",
            };
        $aggregate = $sum ? "COALESCE(SUM($sum), 0)" : 'COUNT(*)';
        try {
            foreach ((clone $query)->selectRaw("$expr as ay, $aggregate as sayi")->groupBy('ay')->pluck('sayi', 'ay') as $month => $count) {
                $month = (int) $month;
                if ($month >= 1 && $month <= 12) $months[$month - 1] = (int) $count;
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return $months;
    }

    /** @return array<string,int|array> posts, comments, members, reactions, views, posts_monthly, comments_monthly */
    public static function site(): array
    {
        try {
            return Cache::remember('year-review:'.self::YEAR.':site:v4', now()->addHour(), function (): array {
                [$from, $to] = self::range();
                $posts = DB::table('posts')->where('is_published', true)->where('is_spam', false)->whereNull('advertisement_id')
                    ->whereBetween('published_at', [$from, $to]);
                $comments = DB::table('comments')->where('is_spam', false)->whereBetween('created_at', [$from, $to]);

                $reactions = DB::table('post_reactions')->whereBetween('created_at', [$from, $to]);
                $members = DB::table('users')->whereBetween('created_at', [$from, $to]);
                $views = DB::table('post_daily_stats')->whereBetween('date', [self::YEAR.'-01-01', self::YEAR.'-12-31']);

                return [
                    'posts_monthly' => self::monthly($posts, 'published_at'),
                    'comments_monthly' => self::monthly($comments, 'created_at'),
                    'reactions_monthly' => self::monthly($reactions, 'created_at'),
                    'members_monthly' => self::monthly($members, 'created_at'),
                    'views_monthly' => self::monthly($views, 'date', 'views', true),
                    'posts' => (clone $posts)->count(),
                    'views' => (int) (clone $posts)->sum('views'),
                    'comments' => DB::table('comments')->where('is_spam', false)->whereBetween('created_at', [$from, $to])->count(),
                    'reactions' => DB::table('post_reactions')->whereBetween('created_at', [$from, $to])->count(),
                    'members' => DB::table('users')->whereBetween('created_at', [$from, $to])->count(),
                    // Kanal sayısı: sitede açık olan bütün kanallar; çizgi bu yıl açılan kanalların aylara göre dağılımı.
                    'channels' => DB::table('channels')->when(\Illuminate\Support\Facades\Schema::hasColumn('channels', 'is_active'), fn ($q) => $q->where('is_active', true))->count(),
                    'channels_monthly' => self::monthly(DB::table('channels')->whereBetween('created_at', [$from, $to]), 'created_at'),
                ];
            });
        } catch (\Throwable $exception) {
            report($exception);

            return [];
        }
    }

    /** Kişisel yıl: yazılar, okunma, alınan tepkiler, yorumlar, yeni takipçiler, en çok okunan yazı, en hareketli ay. */
    public static function forUser(User $user): array
    {
        try {
            return Cache::remember('year-review:'.self::YEAR.':user:'.$user->id.':v3', now()->addMinutes(10), function () use ($user): array {
                [$from, $to] = self::range();
                $posts = DB::table('posts')->where('user_id', $user->id)->where('is_published', true)->where('is_spam', false)
                    ->whereNull('advertisement_id')->whereBetween('published_at', [$from, $to]);
                $top = (clone $posts)->where('audience', 'public')->orderByDesc('views')->orderByDesc('id')->first(['slug', 'title', 'views']);
                $comments = DB::table('comments')->where('user_id', $user->id)->where('is_spam', false)->whereBetween('created_at', [$from, $to]);

                $months = array_fill(1, 12, 0);
                foreach ((clone $posts)->pluck('published_at') as $date) $months[(int) CarbonImmutable::parse($date)->setTimezone('Europe/Istanbul')->month] += 3;
                foreach ((clone $comments)->pluck('created_at') as $date) $months[(int) CarbonImmutable::parse($date)->setTimezone('Europe/Istanbul')->month] += 1;
                $busiest = max($months) > 0 ? array_search(max($months), $months, true) : null;

                return [
                    'posts' => (clone $posts)->count(),
                    'views' => (int) (clone $posts)->sum('views'),
                    'reactions_received' => DB::table('post_reactions')->join('posts', 'posts.id', '=', 'post_reactions.post_id')
                        ->where('posts.user_id', $user->id)->where('post_reactions.user_id', '<>', $user->id)
                        ->whereBetween('post_reactions.created_at', [$from, $to])->count(),
                    'reactions_given' => DB::table('post_reactions')->where('user_id', $user->id)->whereBetween('created_at', [$from, $to])->count(),
                    'comments' => (clone $comments)->count(),
                    'followers' => DB::table('user_follows')->where('following_id', $user->id)->whereBetween('created_at', [$from, $to])->count(),
                    'top_post' => $top && $top->views > 0 ? ['title' => $top->title, 'url' => route('posts.show', ['post' => $top->slug]), 'views' => (int) $top->views] : null,
                    'busiest_month' => $busiest ? CarbonImmutable::create(self::YEAR, $busiest, 1)->locale('tr')->isoFormat('MMMM') : null,
                    'months' => array_values($months),
                    'posts_monthly' => self::monthly($posts, 'published_at'),
                    'comments_monthly' => self::monthly($comments, 'created_at'),
                    'views_monthly' => self::monthly(DB::table('post_daily_stats')->join('posts', 'posts.id', '=', 'post_daily_stats.post_id')
                        ->where('posts.user_id', $user->id)->whereBetween('post_daily_stats.date', [self::YEAR.'-01-01', self::YEAR.'-12-31']), 'post_daily_stats.date', 'post_daily_stats.views', true),
                    'reactions_received_monthly' => self::monthly(DB::table('post_reactions')->join('posts', 'posts.id', '=', 'post_reactions.post_id')
                        ->where('posts.user_id', $user->id)->where('post_reactions.user_id', '<>', $user->id)
                        ->whereBetween('post_reactions.created_at', [$from, $to]), 'post_reactions.created_at'),
                    'followers_monthly' => self::monthly(DB::table('user_follows')->where('following_id', $user->id)->whereBetween('created_at', [$from, $to]), 'created_at'),
                    'reactions_given_monthly' => self::monthly(DB::table('post_reactions')->where('user_id', $user->id)->whereBetween('created_at', [$from, $to]), 'created_at'),
                ];
            });
        } catch (\Throwable $exception) {
            report($exception);

            return [];
        }
    }

    /** Rakamlara göre eğlenceli bir unvan (yalnız gerçek sayılardan). */
    public static function title(array $stats): array
    {
        $posts = (int) ($stats['posts'] ?? 0);
        $comments = (int) ($stats['comments'] ?? 0);
        $given = (int) ($stats['reactions_given'] ?? 0);

        return match (true) {
            $posts >= 20 => ['Yılın Kalemi', 'Bu yıl Ografi’nin en üretken yazarlarındandın.'],
            $posts >= 5 => ['Hikâye Anlatıcısı', 'Yazıların topluluğa yeni kapılar açtı.'],
            $comments >= 30 => ['Sohbetin Ruhu', 'Yorumlarınla tartışmaları canlı tuttun.'],
            $posts >= 1 => ['Yeni Ses', 'İlk adımı attın; devamı 2027’de.'],
            $given >= 20 => ['Cömert Okur', 'Beğendiğin yazıların yazarlarına hep destek oldun.'],
            $comments >= 1 => ['Katılımcı', 'Fikirlerini paylaşmaktan çekinmedin.'],
            default => ['Sessiz Gözlemci', 'Bu yıl çok okudun; 2027 senin sesinin yılı olsun.'],
        };
    }
}
