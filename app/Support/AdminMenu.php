<?php

namespace App\Support;

use App\Filament\Pages;
use App\Filament\Resources;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Yönetim panelinin sol menüsü ve alt bağlantıları tek listeden üretilir.
 * Yeni bir sayfa eklenince aşağıdaki listeye de yazılmalı; yazılmayan sayfa menüde görünmez.
 */
final class AdminMenu
{
    /**
     * Ana menü: her gün kullanılan işler, düz sırayla.
     * Grup => [bölüm => [simge, [sayfa ya da kaynak sınıfı => alt bağlantı adı]]]. Bölüm ilk sayfasını açar;
     * alt bağlantılar yalnız bölüm açıkken görünür.
     */
    private const MENU = [
        '' => [
            'Panel' => ['heroicon-o-home', [Pages\Dashboard::class => 'Panel']],
        ],
        'İçerik' => [
            'Yazılar' => ['heroicon-o-document-text', [Resources\Posts\PostResource::class => 'Yazılar']],
            'Yorumlar' => ['heroicon-o-chat-bubble-left-right', [Resources\Comments\CommentResource::class => 'Yorumlar']],
            'Reels' => ['heroicon-o-film', [Pages\ReelManagement::class => 'Reels']],
            'Kanallar' => ['heroicon-o-rectangle-stack', [Resources\Channels\ChannelResource::class => 'Kanallar']],
            'Etiketler' => ['heroicon-o-hashtag', [Resources\Tags\TagResource::class => 'Etiketler']],
            'Sayfalar' => ['heroicon-o-document-duplicate', [
                Resources\SitePages\SitePageResource::class => 'Tüm sayfalar',
                Pages\SantralPage::class => 'Santral sayfası',
                Resources\SitePageFeedbacks\SitePageFeedbackResource::class => 'Geri bildirimler',
            ]],
            'İçerik özeti' => ['heroicon-o-chart-bar', [Pages\ContentManagement::class => 'İçerik özeti']],
        ],
        'Topluluk' => [
            'Üyeler' => ['heroicon-o-users', [
                Resources\Users\UserResource::class => 'Tüm üyeler',
                Resources\AccountDeletionRequests\AccountDeletionRequestResource::class => 'Hesap silme talepleri',
            ]],
            'Destek ve şikayetler' => ['heroicon-o-lifebuoy', [
                Pages\FeedbackManagement::class => 'Genel bakış',
                Resources\PostReports\PostReportResource::class => 'Yazı şikayetleri',
                Resources\SupportTickets\SupportTicketResource::class => 'Destek talepleri',
            ]],
            'Koruma' => ['heroicon-o-shield-check', [
                Pages\Protection::class => 'Koruma ayarları',
                Resources\ProfileNotes\ProfileNoteResource::class => 'Spam profil notları',
            ]],
            'Görev ve ödüller' => ['heroicon-o-trophy', [
                Pages\ReputationManagement::class => 'İtibar ve görevler',
                Pages\RewardBadges::class => 'Ödül rozetleri',
                Resources\Collectibles\CollectibleResource::class => 'Koleksiyon',
            ]],
        ],
        'Gelir' => [
            'Reklamlar' => ['heroicon-o-megaphone', [
                Pages\AdvertisementManager::class => 'Genel bakış',
                Resources\Advertisements\AdvertisementResource::class => 'Tüm reklamlar',
                Pages\AdvertisementPricing::class => 'Fiyatlandırma',
            ]],
            'Shop' => ['heroicon-o-shopping-bag', [
                Resources\ShopOrders\ShopOrderResource::class => 'Siparişler',
                Pages\ShopManagement::class => 'Ürünler ve vitrin',
            ]],
            'PRO abonelikler' => ['heroicon-o-star', [Resources\ProSubscriptions\ProSubscriptionResource::class => 'PRO abonelikler']],
        ],
    ];

    /** Ayarlar menüsü: bir ayar sayfası açıkken ana menünün yerine gelir. Yapısı MENU ile aynıdır. */
    private const SETTINGS = [
        'Site' => [
            'Marka' => ['heroicon-o-swatch', [Pages\SiteBranding::class => 'Marka']],
            'E-posta' => ['heroicon-o-envelope', [Pages\MailSettings::class => 'E-posta']],
            'Widget\'lar' => ['heroicon-o-squares-2x2', [Pages\WidgetManagement::class => 'Widget\'lar']],
            'Tepkiler' => ['heroicon-o-face-smile', [Resources\CustomReactions\CustomReactionResource::class => 'Tepkiler']],
            'Yedekleme' => ['heroicon-o-cloud-arrow-up', [Pages\GoogleDriveSettings::class => 'Yedekleme']],
        ],
        'Bildirimler' => [
            'Bildirim merkezi' => ['heroicon-o-bell', [Pages\NotificationManagement::class => 'Bildirim merkezi']],
            '2026 yıl özeti' => ['heroicon-o-calendar', [Pages\YearReviewManagement::class => '2026 yıl özeti']],
        ],
        'Arama ve yayın' => [
            'SEO' => ['heroicon-o-magnifying-glass', [Pages\SeoSettings::class => 'SEO']],
            'Site haritası' => ['heroicon-o-map', [Pages\SitemapManager::class => 'Site haritası']],
            'RSS akışı' => ['heroicon-o-rss', [Pages\RssManager::class => 'RSS akışı']],
            'Dış kaynaklar' => ['heroicon-o-arrow-down-on-square', [Pages\RssSources::class => 'Dış kaynaklar']],
        ],
        'Uygulama' => [
            'Uygulama (PWA)' => ['heroicon-o-device-phone-mobile', [Pages\PwaManagement::class => 'Uygulama (PWA)']],
            'Web performansı' => ['heroicon-o-bolt', [Pages\PageSpeedReport::class => 'Web performansı']],
        ],
    ];

    /** Menüde ayrı yazılmayan alt sayfaların bağlı olduğu sayfa. */
    private const CHILDREN = [Pages\RssSourceManage::class => Pages\RssSources::class];

    public static function navigation(NavigationBuilder $builder): NavigationBuilder
    {
        $settings = self::inSettings();
        $groups = $settings ? [NavigationGroup::make()->items([
            NavigationItem::make('Yönetime dön')->icon('heroicon-o-arrow-left')->url(self::url(Pages\Dashboard::class)),
        ])] : [];
        foreach ($settings ? self::SETTINGS : self::MENU as $group => $sections) {
            $items = [];
            foreach ($sections as $label => [$icon, $tabs]) {
                $tabs = self::accessible($tabs);
                if ($tabs === []) continue;
                $classes = array_keys($tabs);
                $waiting = array_sum(array_map(self::waiting(...), $classes));
                $items[] = NavigationItem::make($label)->icon($icon)->url(self::url($classes[0]))
                    ->isActiveWhen(fn (): bool => collect($classes)->contains(fn (string $class) => self::isCurrent($class)))
                    ->badge($waiting > 0 ? (string) $waiting : null)
                    ->childItems(count($tabs) < 2 ? [] : array_map(fn (string $class, string $tab) => NavigationItem::make($tab)->url(self::url($class))
                        ->isActiveWhen(fn (): bool => self::isCurrent($class))
                        ->badge(($count = self::waiting($class)) > 0 ? (string) $count : null), $classes, $tabs));
            }
            if ($items === []) continue;
            $groups[] = NavigationGroup::make($group === '' ? null : $group)->items($items)->collapsible(false);
        }

        return $builder->groups($groups);
    }

    public static function inSettings(): bool
    {
        foreach (self::SETTINGS as $sections) {
            foreach ($sections as [, $tabs]) {
                if (array_filter(array_keys($tabs), self::isCurrent(...)) !== []) return true;
            }
        }

        return false;
    }

    /** Menünün altındaki "Ayarlar" bağlantısı: açılabilen ilk ayar sayfası. */
    public static function settingsUrl(): ?string
    {
        foreach (self::SETTINGS as $sections) {
            foreach ($sections as [, $tabs]) {
                if ($class = array_key_first(self::accessible($tabs))) return self::url($class);
            }
        }

        return null;
    }

    /** Panelin üstündeki "Bekleyen işler" kutusu. @return array<int,array{label:string,url:string,count:int}> */
    public static function waitingJobs(): array
    {
        $labels = [
            Resources\PostReports\PostReportResource::class => 'Yazı şikayeti',
            Resources\SupportTickets\SupportTicketResource::class => 'Yeni destek talebi',
            Resources\Advertisements\AdvertisementResource::class => 'Onay bekleyen reklam',
            Resources\ProSubscriptions\ProSubscriptionResource::class => 'PRO ödemesi',
            Resources\ShopOrders\ShopOrderResource::class => 'Shop siparişi',
            Resources\AccountDeletionRequests\AccountDeletionRequestResource::class => 'Hesap silme talebi',
        ];
        $jobs = [];
        foreach ($labels as $class => $label) {
            if (($count = self::waiting($class)) > 0 && $class::canAccess()) $jobs[] = ['label' => $label, 'url' => self::url($class), 'count' => $count];
        }

        return $jobs;
    }

    /** İşlem bekleyen kayıt sayısı; tablo yoksa ya da sorgu başarısızsa menü yine açılır. */
    private static function waiting(string $class): int
    {
        static $counts = null;
        $counts ??= new \WeakMap;
        $key = request();
        $cached = $counts[$key] ?? [];

        if (! array_key_exists($class, $cached)) {
            $cached[$class] = (int) rescue(fn () => match ($class) {
                Resources\PostReports\PostReportResource::class => \App\Models\PostReport::query()->where('status', 'pending')->count(),
                Resources\AccountDeletionRequests\AccountDeletionRequestResource::class => \App\Models\AccountDeletionRequest::query()->where('status', 'pending')->count(),
                default => is_subclass_of($class, \Filament\Resources\Resource::class) ? $class::getNavigationBadge() : 0,
            }, 0, false);
            $counts[$key] = $cached;
        }

        return $cached[$class];
    }

    private static function accessible(array $tabs): array
    {
        return array_filter($tabs, fn (string $class): bool => $class::canAccess(), ARRAY_FILTER_USE_KEY);
    }

    private static function url(string $class): string
    {
        return $class::getUrl(panel: 'admin');
    }

    private static function isCurrent(string $class): bool
    {
        if (is_subclass_of($class, \Filament\Resources\Resource::class)) return Str::is($class::getRouteBaseName().'.*', self::routeName());
        $children = array_keys(self::CHILDREN, $class, true);

        return in_array(self::routeName(), array_map(fn (string $page) => $page::getRouteName(), [$class, ...$children]), true);
    }

    /** Açık sayfanın rotası. Menü Livewire ile yenilenirken istek adresi değişir; o zaman gelinen sayfaya bakılır. */
    private static function routeName(): string
    {
        if (! request()->hasHeader('X-Livewire')) return (string) request()->route()?->getName();

        return (string) rescue(fn () => app('router')->getRoutes()->match(Request::create(url()->previous()))->getName(), '', false);
    }
}
