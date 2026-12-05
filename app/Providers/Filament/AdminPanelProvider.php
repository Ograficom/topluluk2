<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\AdminOverview;
use App\Filament\Pages\FeedbackManagement;
use App\Models\PostReport;
use App\Models\SiteSetting;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\Dashboard;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        if (class_exists(\MortalKiller\FilamentSkeletonLoading\SkeletonLoadingPlugin::class)) {
            $panel->plugin(\MortalKiller\FilamentSkeletonLoading\SkeletonLoadingPlugin::make()
                // Testlerde tablolar sayfayla birlikte gelir: ertelenen tabloda ilk HTML'de satır olmaz, liste testleri bozulurdu.
                ->deferTables(fn (\Filament\Tables\Table $table): bool => ! app()->runningUnitTests() && $table->getLivewire() instanceof \Filament\Resources\Pages\ListRecords)
                ->showSkeletonsOnTableUpdate()
                ->globalSearchSkeletons()
                ->selectSearchSkeletons());
        }

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName(fn (): string => (SiteSetting::current()?->brand_name ?? SiteSetting::DEFAULT_BRAND_NAME).' Yönetim')
            ->brandLogo(fn (): ?string => SiteSetting::current()?->brandLogoUrl())
            ->brandLogoHeight('36px')
            ->favicon(fn (): ?string => SiteSetting::current()?->faviconUrl() ?? asset('assets/img/meta/logo.svg'))
            ->login()
            ->hiddenErrorNotification(500)
            ->hiddenErrorNotification(502)
            ->hiddenErrorNotification(503)
            ->hiddenErrorNotification(504)
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->navigationGroups([
                NavigationGroup::make()->label('Ayarlar'),
                NavigationGroup::make()->label('Kullanıcı Yönetimi'),
            ])
            ->navigationItems([
                NavigationItem::make('İletişim')
                    ->icon(Heroicon::OutlinedLifebuoy)
                    ->url(fn (): string => FeedbackManagement::getUrl())
                    ->badge(
                        fn (): ?string => rescue(
                            fn (): ?string => ($count = PostReport::query()->where('status', 'pending')->count()) > 0 ? (string) $count : null,
                            null,
                        ),
                        'danger',
                    )
                    ->isActiveWhen(fn (): bool => request()->is('admin/feedback-management', 'admin/post-reports*', 'admin/support-tickets*'))
                    ->sort(3),
            ])
            ->renderHook(
                PanelsRenderHook::PAGE_START,
                fn (): string => match (true) {
                    request()->is('admin/content-management', 'admin/channels*', 'admin/comments*', 'admin/posts*', 'admin/tags*', 'admin/rss-sources*')
                        => view('filament.components.content-management-tabs')->render(),
                    request()->is('admin/settings-management', 'admin/site-branding', 'admin/mail-settings', 'admin/notification-management', 'admin/seo-settings', 'admin/sitemap-manager', 'admin/rss-manager', 'admin/site-pages*', 'admin/pwa-management')
                        => view('filament.components.settings-tabs')->render(),
                    request()->is('admin/feedback-management', 'admin/post-reports*', 'admin/support-tickets*')
                        => view('filament.components.feedback-management-tabs')->render(),
                    request()->is('admin/advertisement-manager', 'admin/advertisements*', 'admin/advertisement-pricing')
                        => view('filament.components.advertisement-manager-tabs')->render(),
                    default => '',
                },
            )
            ->colors(['primary' => Color::Blue])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class, \App\Filament\Pages\NewYearManagement::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([AdminOverview::class])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
