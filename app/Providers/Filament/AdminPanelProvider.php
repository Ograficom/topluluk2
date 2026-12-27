<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\AdminOverview;
use App\Models\SiteSetting;
use App\Support\AdminMenu;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\Dashboard;
use Filament\FontProviders\LocalFontProvider;
use Filament\Navigation\NavigationBuilder;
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
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName(fn (): string => (SiteSetting::current()?->brand_name ?? SiteSetting::DEFAULT_BRAND_NAME).' Yönetim')
            ->brandLogo(fn (): ?string => SiteSetting::current()?->brandLogoUrl())
            ->brandLogoHeight('36px')
            ->favicon(fn (): ?string => SiteSetting::current()?->faviconUrl() ?? asset('assets/img/meta/logo.svg'))
            ->login()
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->navigation(fn (NavigationBuilder $builder): NavigationBuilder => AdminMenu::navigation($builder))
            ->sidebarWidth('16.5rem')
            ->font('Roboto', url: asset('assets/admin/roboto.css'), provider: LocalFontProvider::class)
            // Bölüm sekmeleri: menü ve sekmeler App\Support\AdminMenu listesinden gelir.
            ->renderHook(PanelsRenderHook::PAGE_START, fn (array $scopes): string => ($section = AdminMenu::section($scopes))
                ? view('filament.components.section-tabs', ['section' => $section])->render() : '')
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn (): string => '<a class="og-site" href="'.e(url('/')).'" target="_blank" rel="noopener">Siteyi aç</a>')
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => collect(['utilities', 'panel'])
                ->map(fn (string $file) => '<link rel="stylesheet" href="'.e(asset('assets/admin/'.$file.'.css').'?v='.@filemtime(public_path('assets/admin/'.$file.'.css'))).'">')->implode(''))
            ->colors(['primary' => Color::hex('#0B5DD7')])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class, \App\Filament\Pages\YearReviewManagement::class])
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
