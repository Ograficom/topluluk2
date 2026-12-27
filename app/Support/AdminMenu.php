<?php

namespace App\Support;

use App\Filament\Pages;
use App\Filament\Resources;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;

/**
 * Yönetim panelinin menüsü ve sayfa içi sekmeleri tek listeden üretilir.
 * Yeni bir sayfa eklenince aşağıdaki listeye de yazılmalı; yazılmayan sayfa menüde görünmez.
 */
final class AdminMenu
{
    /** Grup => [bölüm => [simge, [sayfa ya da kaynak sınıfı => sekme adı]]]. Bölümün bağlantısı ilk sekmesidir. */
    private const MENU = [
        '' => [
            'Panel' => ['heroicon-o-home', [Pages\Dashboard::class => 'Panel']],
        ],
        'İçerik' => [
            'İçerikler' => ['heroicon-o-document-text', [
                Resources\Posts\PostResource::class => 'Yazılar',
                Resources\Comments\CommentResource::class => 'Yorumlar',
                Resources\Channels\ChannelResource::class => 'Kanallar',
                Resources\Tags\TagResource::class => 'Etiketler',
                Pages\RssSources::class => 'Dış kaynaklar',
                Pages\ContentManagement::class => 'Özet',
            ]],
            'Reels' => ['heroicon-o-film', [Pages\ReelManagement::class => 'Reels']],
            'Sayfalar' => ['heroicon-o-rectangle-stack', [
                Resources\SitePages\SitePageResource::class => 'Sayfalar',
                Pages\SantralPage::class => 'Santral sayfası',
                Resources\SitePageFeedbacks\SitePageFeedbackResource::class => 'Sayfa geri bildirimleri',
            ]],
        ],
        'Topluluk' => [
            'Üyeler' => ['heroicon-o-users', [
                Resources\Users\UserResource::class => 'Üyeler',
                Resources\ProSubscriptions\ProSubscriptionResource::class => 'PRO abonelikler',
                Resources\AccountDeletionRequests\AccountDeletionRequestResource::class => 'Hesap silme talepleri',
            ]],
            'Destek ve şikayetler' => ['heroicon-o-lifebuoy', [
                Pages\FeedbackManagement::class => 'Genel bakış',
                Resources\PostReports\PostReportResource::class => 'Yazı şikayetleri',
                Resources\SupportTickets\SupportTicketResource::class => 'Destek talepleri',
            ]],
            'Koruma' => ['heroicon-o-shield-check', [
                Pages\Protection::class => 'Koruma',
                Resources\ProfileNotes\ProfileNoteResource::class => 'Spam profil notları',
            ]],
            'İtibar ve ödüller' => ['heroicon-o-trophy', [
                Pages\ReputationManagement::class => 'İtibar ve görevler',
                Pages\RewardBadges::class => 'Ödül rozetleri',
                Resources\Collectibles\CollectibleResource::class => 'Koleksiyon',
            ]],
            'Tepkiler' => ['heroicon-o-face-smile', [Resources\CustomReactions\CustomReactionResource::class => 'Tepkiler']],
        ],
        'Gelir' => [
            'Reklamlar' => ['heroicon-o-megaphone', [
                Pages\AdvertisementManager::class => 'Genel bakış',
                Resources\Advertisements\AdvertisementResource::class => 'Reklamlar',
                Pages\AdvertisementPricing::class => 'Fiyatlandırma',
            ]],
            'Shop' => ['heroicon-o-shopping-bag', [
                Resources\ShopOrders\ShopOrderResource::class => 'Siparişler',
                Pages\ShopManagement::class => 'Ürünler ve vitrin',
            ]],
        ],
        'Ayarlar' => [
            'Genel ayarlar' => ['heroicon-o-cog-6-tooth', [
                Pages\SiteBranding::class => 'Marka',
                Pages\MailSettings::class => 'E-posta',
                Pages\WidgetManagement::class => 'Widget\'lar',
                Pages\GoogleDriveSettings::class => 'Yedekleme',
            ]],
            'Bildirimler' => ['heroicon-o-bell', [
                Pages\NotificationManagement::class => 'Bildirim merkezi',
                Pages\YearReviewManagement::class => '2026 yıl özeti',
            ]],
            'Arama ve SEO' => ['heroicon-o-magnifying-glass', [
                Pages\SeoSettings::class => 'SEO',
                Pages\SitemapManager::class => 'Site haritası',
                Pages\RssManager::class => 'RSS akışı',
            ]],
            'Uygulama ve performans' => ['heroicon-o-device-phone-mobile', [
                Pages\PwaManagement::class => 'Uygulama (PWA)',
                Pages\PageSpeedReport::class => 'Web performansı',
            ]],
        ],
    ];

    /** Kendi sekmesi olmayan alt sayfaların bağlı olduğu sekme. */
    private const CHILDREN = [Pages\RssSourceManage::class => Pages\RssSources::class];

    public static function navigation(NavigationBuilder $builder): NavigationBuilder
    {
        $groups = [];
        foreach (self::MENU as $group => $sections) {
            $items = [];
            foreach ($sections as $label => [$icon, $tabs]) {
                $tabs = self::accessible($tabs);
                if ($tabs === []) continue;
                $classes = array_keys($tabs);
                $waiting = array_sum(array_map(self::waiting(...), $classes));
                $items[] = NavigationItem::make($label)->icon($icon)->url(self::url($classes[0]))
                    ->isActiveWhen(fn (): bool => collect($classes)->contains(fn (string $class) => self::isCurrent($class)))
                    ->badge($waiting > 0 ? (string) $waiting : null);
            }
            if ($items === []) continue;
            $groups[] = NavigationGroup::make($group === '' ? null : $group)->items($items)->collapsible(false);
        }

        return $builder->groups($groups);
    }

    /**
     * Açık sayfanın bölümündeki sekmeler. Sayfa sınıfına bakılır, adrese değil: Livewire güncellemesinde adres değişir.
     *
     * @param  array<int,string>  $scopes
     * @return array{label:string,tabs:array<int,array{label:string,url:string,active:bool,waiting:int}>}|null
     */
    public static function section(array $scopes): ?array
    {
        $scopes = array_map(fn (string $scope) => self::CHILDREN[$scope] ?? $scope, $scopes);
        foreach (self::MENU as $sections) {
            foreach ($sections as $label => [, $tabs]) {
                if (array_intersect(array_keys($tabs), $scopes) === []) continue;
                $tabs = self::accessible($tabs);
                if (count($tabs) < 2) return null;

                return ['label' => $label, 'tabs' => array_map(fn (string $class, string $tab) => [
                    'label' => $tab, 'url' => self::url($class), 'active' => in_array($class, $scopes, true), 'waiting' => self::waiting($class),
                ], array_keys($tabs), $tabs)];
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
        if (is_subclass_of($class, \Filament\Resources\Resource::class)) return request()->routeIs($class::getRouteBaseName().'.*');
        $children = array_keys(self::CHILDREN, $class, true);

        return request()->routeIs(array_map(fn (string $page) => $page::getRouteName(), [$class, ...$children]));
    }
}
