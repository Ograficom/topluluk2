<?php

namespace App\Providers;

use App\Models\Advertisement;
use App\Models\Channel;
use App\Models\Comment;
use App\Models\Post;
use App\Models\PostReaction;
use App\Models\SiteSetting;
use App\Models\MailSetting;
use App\Models\SitePage;
use App\Models\Tag;
use App\Observers\SitemapObserver;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        VerifyEmail::toMailUsing(function (object $notifiable, string $url): MailMessage {
            $siteSettings = SiteSetting::current();
            $brandName = filled($siteSettings?->brand_name) ? $siteSettings->brand_name : 'OgraFi';
            $logoUrl = filled($siteSettings?->brandLogoUrl()) ? url($siteSettings->brandLogoUrl()) : null;

            return (new MailMessage)
                ->subject($brandName.' | E-posta adresini doğrula')
                ->view([
                    'html' => 'emails.verify-email',
                    'text' => 'emails.verify-email-text',
                ], [
                    'url' => $url,
                    'user' => $notifiable,
                    'brandName' => $brandName,
                    'logoUrl' => $logoUrl,
                ]);
        });

        try {
            $mailSettings = \Illuminate\Support\Facades\Schema::hasTable('mail_settings')
                ? MailSetting::query()->find(1)
                : null;

            if ($mailSettings) {
                config([
                    'mail.default' => $mailSettings->enabled ? $mailSettings->mailer : 'log',
                    'mail.mailers.smtp.transport' => 'smtp',
                    'mail.mailers.smtp.scheme' => $mailSettings->scheme,
                    'mail.mailers.smtp.host' => $mailSettings->host,
                    'mail.mailers.smtp.port' => $mailSettings->port,
                    'mail.mailers.smtp.username' => $mailSettings->username,
                    'mail.mailers.smtp.password' => $mailSettings->password,
                    'mail.from.address' => $mailSettings->from_address,
                    'mail.from.name' => $mailSettings->from_name,
                ]);
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        Post::observe(SitemapObserver::class);
        Channel::observe(SitemapObserver::class);
        Tag::observe(SitemapObserver::class);
        SitePage::observe(SitemapObserver::class);

        View::composer('layouts.app', function ($view): void {
            $viewer = auth()->user();
            $siteSettings = SiteSetting::current();

            // Keep sidebar advertising off utility, account and other non-editorial screens.
            $allowSidebarAds = ! $viewer?->isPro()
                && request()->routeIs('posts.index', 'legacy.home', 'posts.show', 'channels.show', 'tags.show')
                && ! request()->filled('q');

            $view->with([
                'brandName' => $siteSettings?->brand_name ?? SiteSetting::DEFAULT_BRAND_NAME,
                'brandLogoUrl' => $siteSettings?->brandLogoUrl(),
                'faviconUrl' => $siteSettings?->faviconUrl(),
                'faviconMimeType' => $siteSettings?->faviconMimeType(),
                'seoSettings' => $siteSettings,
                'navigationChannels' => Channel::query()->active()->orderBy('name')->limit(8)->get(),
                'sidebarAdvertisement' => ! $allowSidebarAds ? null : Advertisement::query()
                    ->deliverable()
                    ->where('show_in_sidebar_widget', true)
                    ->with('user')
                    ->inRandomOrder()
                    ->first(),
                'sidebarAdvertisementNextStartAt' => ! $allowSidebarAds ? null : Advertisement::query()
                    ->where('status', 'approved')
                    ->where('show_in_sidebar_widget', true)
                    ->where('starts_at', '>', now())
                    ->where('ends_at', '>', now())
                    ->where(fn (\Illuminate\Database\Eloquent\Builder $q) => $q->where('billing_type', 'free')
                        ->orWhere(fn (\Illuminate\Database\Eloquent\Builder $paid) => $paid->where('payment_status', 'paid')
                            ->whereColumn('spent_amount', '<', 'total_budget')))
                    ->min('starts_at'),
                'sidebarAuthors' => User::query()
                    ->whereNotNull('username')
                    ->where('username', '<>', '')
                    ->withCount('posts')
                    ->orderByDesc('posts_count')
                    ->limit(5)
                    ->get(),
                'popularTags' => Post::query()
                    ->published()
                    ->latest('published_at')
                    ->limit(200)
                    ->pluck('tags')
                    ->flatMap(fn ($tags) => $tags ?? [])
                    ->filter(fn ($tag) => is_string($tag) && trim($tag) !== '')
                    ->countBy()
                    ->sortDesc()
                    ->take(8),
                'sidebarPosts' => Post::query()
                    ->published()
                    ->with('user')
                    ->when(! $viewer?->show_adult_content, fn ($query) => $query->where('is_adult', false))
                    ->withCount('comments')
                    ->withCount([
                        'reactions as likes_count' => fn ($query) => $query->where('type', PostReaction::LIKE),
                    ])
                    ->orderByDesc('views')
                    ->limit(4)
                    ->get(),
                'sidebarComments' => Comment::query()
                    ->with(['user', 'post'])
                    ->whereHas('post', fn (Builder $query) => $query
                        ->published()
                        ->when(! $viewer?->show_adult_content, fn (Builder $query) => $query->where('is_adult', false))
                        ->when($viewer, fn (Builder $query) => $query
                            ->whereNotIn('user_id', $viewer->blockedUsers()->select('users.id'))
                            ->whereNotIn('user_id', $viewer->blockedByUsers()->select('users.id'))))
                    ->orderByDesc(Post::query()
                        ->selectRaw('count(*)')
                        ->whereColumn('posts.id', 'comments.post_id'))
                    ->latest('comments.created_at')
                    ->limit(5)
                    ->get(),
            ]);
        });

        View::composer(['posts.index', 'pages.show', 'channels.show'], function ($view): void {
            $siteSettings = SiteSetting::current();

            $view->with([
                'brandName' => $siteSettings?->brand_name ?? SiteSetting::DEFAULT_BRAND_NAME,
                'seoSettings' => $siteSettings,
            ]);
        });

        View::composer('layouts._footer', function ($view): void {
            $siteSettings = SiteSetting::current();

            $view->with([
                'brandName' => $siteSettings?->brand_name ?? SiteSetting::DEFAULT_BRAND_NAME,
                'footerYear' => $siteSettings?->footer_year ?? now()->year,
                'footerPages' => SitePage::query()
                    ->published()
                    ->where('show_in_footer', true)
                    ->orderBy('footer_sort_order')
                    ->orderBy('title')
                    ->get(['title', 'slug']),
                'footerSocialLinks' => [
                    'instagram' => $siteSettings?->instagram_url,
                    'telegram' => $siteSettings?->telegram_url,
                    'threads' => $siteSettings?->threads_url,
                ],
            ]);
        });
    }
}
