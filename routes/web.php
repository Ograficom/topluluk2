<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdvertisementController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PostInteractionController;
use App\Http\Controllers\PostReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SiteBrandingController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\RssController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\RssReaderController;
use App\Http\Controllers\SocialAuthController;
use App\Models\SupportTicket;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;


Route::get('/pwa/icon/{icon}', [\App\Http\Controllers\PwaIconController::class, 'show'])
    ->where('icon', '192|512|maskable-512')->name('pwa.icon');

Route::get('/pwa/personal-icon/{variant}/{size}', [\App\Http\Controllers\PwaIconController::class, 'personal'])
    ->where('variant', 'night|ocean|gold|pastel|ice')->where('size', '192|512')->name('pwa.personal-icon');

Route::get('/manifest.webmanifest', function (\Illuminate\Http\Request $request) {
    $settings = \App\Models\SiteSetting::current();
    abort_unless($settings?->pwa_enabled ?? true, 404);

    $icons = \App\Http\Controllers\PwaIconController::manifestIcons($settings);
    $variant = \App\Support\PersonalAppIcon::selected($request);
    if ($variant !== 'classic') $icons = \App\Support\PersonalAppIcon::icons($variant);
    $shortcutIcon = $icons[0];

    $startUrl = $settings?->pwa_start_url ?: '/';
    if (! str_starts_with($startUrl, '/') || str_starts_with($startUrl, '//')) $startUrl = '/';

    $advanced = $settings?->pwa_advanced ?? [];
    $display = $settings?->pwa_display ?: 'standalone';
    $desktopModes = ($advanced['desktop_mode'] ?? 'overlay') === 'tabbed'
        ? ['tabbed', 'window-controls-overlay', 'standalone', 'minimal-ui']
        : ['window-controls-overlay', 'tabbed', 'standalone', 'minimal-ui'];

    $manifest = [
        'id' => '/',
        'name' => $settings?->pwa_name ?: 'OgraFi',
        'short_name' => $settings?->pwa_short_name ?: 'OgraFi',
        'description' => $settings?->pwa_description ?: 'OgraFi topluluk uygulaması',
        'lang' => 'tr-TR',
        'dir' => 'ltr',
        'start_url' => $startUrl,
        'scope' => '/',
        'display' => $settings?->pwa_display ?: 'standalone',
        'display_override' => $display === 'standalone' ? $desktopModes : [$display],
        'launch_handler' => ['client_mode' => ['navigate-existing', 'auto']],
        'edge_side_panel' => ['preferred_width' => 480],
        'tab_strip' => ['new_tab_button' => ['url' => '/last-posts']],
        'related_applications' => [
            ['platform' => 'play', 'id' => 'com.ografi.twa', 'url' => 'https://play.google.com/store/apps/details?id=com.ografi.twa'],
        ],
        'note_taking' => ['new_note_url' => '/pwa/notes'],
        'share_target' => [
            'action' => '/posts/create',
            'method' => 'GET',
            'enctype' => 'application/x-www-form-urlencoded',
            'params' => ['title' => 'share_title', 'text' => 'share_text', 'url' => 'share_url'],
        ],
        'file_handlers' => [
            ['action' => '/posts/create?open_files=1', 'accept' => [
                'image/jpeg' => ['.jpg', '.jpeg'],
                'image/png' => ['.png'],
                'image/webp' => ['.webp'],
                'image/gif' => ['.gif'],
            ]],
        ],
        'protocol_handlers' => [
            ['protocol' => 'web+ografi', 'url' => '/pwa/open?uri=%s'],
        ],
        'orientation' => $settings?->pwa_orientation ?: 'any',
        'background_color' => $settings?->pwa_background_color ?: '#f7f9fd',
        'theme_color' => $settings?->pwa_theme_color ?: '#2563eb',
        'categories' => ['social', 'news'],
        'icons' => $icons,
        'shortcuts' => [
            ['name' => 'Gönderi oluştur', 'short_name' => 'Yeni gönderi', 'description' => 'Yeni bir gönderi yaz', 'url' => '/posts/create', 'icons' => [$shortcutIcon]],
            ['name' => 'Bildirimler', 'short_name' => 'Bildirimler', 'description' => 'Bildirimlerini görüntüle', 'url' => '/notifications', 'icons' => [$shortcutIcon]],
            ['name' => 'Mesajlar', 'short_name' => 'Mesajlar', 'description' => 'Sohbetlerini aç', 'url' => '/messenger', 'icons' => [$shortcutIcon]],
            ['name' => 'Son gönderiler', 'short_name' => 'Son gönderiler', 'description' => 'Topluluktaki son gönderileri keşfet', 'url' => '/last-posts', 'icons' => [$shortcutIcon]],
        ],
        'widgets' => [
            [
                'name' => 'OgraFi Hızlı Erişim',
                'short_name' => 'OgraFi',
                'description' => 'Son gönderilere, kanallara ve yeni gönderi oluşturmaya hızlı eriş.',
                'tag' => 'ografi-quick-access',
                'template' => 'ografi-quick-access',
                'ms_ac_template' => '/widgets/quick-access.json',
                'data' => '/pwa/widget-data',
                'icons' => [$shortcutIcon],
                'update' => 3600,
                'type' => 'application/json',
                'auth' => false,
                'multiple' => false,
                'screenshots' => [
                    ['src' => '/widgets/quick-access-preview.png', 'sizes' => '320x320', 'type' => 'image/png', 'platform' => 'Windows', 'label' => 'OgraFi hızlı erişim widgetı'],
                ],
            ],
        ],
        'screenshots' => [
            [
                'src' => '/assets/img/pwa/feed-desktop.jpg',
                'sizes' => '960x540',
                'type' => 'image/jpeg',
                'form_factor' => 'wide',
                'label' => 'OgraFi ana akışı',
            ],
            [
                'src' => '/assets/img/pwa/channels-desktop.jpg',
                'sizes' => '960x540',
                'type' => 'image/jpeg',
                'form_factor' => 'wide',
                'label' => 'OgraFi kanalları',
            ],
            [
                'src' => '/assets/img/pwa/feed-mobile.jpg',
                'sizes' => '390x844',
                'type' => 'image/jpeg',
                'form_factor' => 'narrow',
                'label' => 'OgraFi mobil ana akışı',
            ],
        ],
        'prefer_related_applications' => false,
    ];
    if (filled($advanced['iarc_rating_id'] ?? null)) {
        $manifest['iarc_rating_id'] = $advanced['iarc_rating_id'];
    }
    $origins = \App\Support\PwaCapabilities::scopeOrigins($advanced['scope_origins'] ?? '');
    if ($origins !== []) {
        $manifest['scope_extensions'] = array_map(fn (string $origin) => ['type' => 'origin', 'origin' => $origin], $origins);
    }

    return response()->json($manifest)->header('Content-Type', 'application/manifest+json; charset=UTF-8')
      ->header('Cache-Control', 'private, no-cache, no-store, must-revalidate')->header('Vary', 'Cookie');
})->name('pwa.manifest');

// Device-local notes and public widget data do not use authenticated content.
Route::view('/pwa/notes', 'pwa.notes')->name('pwa.notes');
Route::get('/pwa/widget-data', function () {
    $headlines = \App\Models\Post::query()->published()->where('posts.audience', 'public')->whereNull('advertisement_id')
        ->where('is_adult', false)->where('is_spam', false)
        ->latest('published_at')->limit(3)->pluck('title')->map(fn ($title) => \Illuminate\Support\Str::limit(strip_tags($title), 100))->values();
    return response()->json([
        'headline' => 'Son gönderiler',
        'description' => 'Gerçekleşmiş Hayaller',
        'latest' => $headlines->map(fn ($title) => '• '.$title)->implode("\n") ?: 'Yeni gönderileri keşfet.',
    ])->header('Cache-Control', 'no-store');
})->name('pwa.widget-data');

// Registered links may open only known, same-origin pages.
Route::get('/pwa/open', function (\Illuminate\Http\Request $request) {
    $uri = $request->query('uri');
    abort_unless(is_string($uri) && strlen($uri) <= 2048, 400);
    $parts = parse_url($uri);
    abort_unless(is_array($parts) && ($parts['scheme'] ?? '') === 'web+ografi', 400);
    $target = match ($parts['host'] ?? '') {
        'home' => '/',
        'latest' => '/last-posts',
        'channels' => '/channels',
        'create' => '/posts/create',
        'notifications' => '/notifications',
        'messages' => '/messenger',
        default => null,
    };
    abort_unless($target !== null, 400);
    return redirect($target);
})->name('pwa.open');

Route::get('/offline', function () {
    return response()->view('pwa.offline', [
        'settings' => \App\Models\SiteSetting::current(),
    ])->header('Cache-Control', 'no-store');
})->name('pwa.offline');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/rss', [RssController::class, 'all'])->name('rss.all');
Route::get('/rss.xml', fn () => redirect()->route('rss.all', status: 301))->name('rss.xml');
Route::get('/feed/latest.xml', [RssController::class, 'latest'])->name('rss.latest');
Route::get('/feed/authors/{username}.xml', [RssController::class, 'author'])->name('rss.author');
Route::get('/feed/channels/{slug}.xml', [RssController::class, 'channel'])->name('rss.channel');
Route::get('/feed/tags/{slug}.xml', [RssController::class, 'tag'])->name('rss.tag');
// Kart/liste görsel kopyaları (App\Support\ListeGorseli): dizine kapalı, uzun önbellekli.
Route::get('/liste-gorsel/{path}', function (string $path) {
    abort_unless(preg_match('#^[A-Za-z0-9_\-/.]+\.(?:jpe?g|png|webp|gif|avif)$#i', $path) && ! str_contains($path, '..'), 404);
    $root = realpath(storage_path('app/public'));
    $file = realpath(storage_path('app/public/'.$path));
    abort_unless($root && $file && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file), 404);

    return response()->file($file, [
        'X-Robots-Tag' => 'noindex, noimageindex',
        'Cache-Control' => 'public, max-age=31536000, immutable',
    ]);
})->where('path', '.*')->name('liste-gorsel');
Route::get('/robots.txt', function () {
    // public/robots.txt sunucuda doğrudan verilir; bu rota yalnız o dosya yoksa devreye girer ve aynı kuralları üretir.
    $disallow = ['/admin', '/signin', '/signup', '/forgot-password', '/reset-password/', '/messenger', '/favorites', '/settings', '/taslaklar', '/yazar-araclari/', '/istatistiklerim', '/bulten/', '/liste-gorsel/'];
    $content = "User-agent: *\nAllow: /\n".collect($disallow)->map(fn ($path) => "Disallow: {$path}\n")->implode('')
        ."\nSitemap: ".\App\Support\CanonicalUrl::normalize(url('/sitemap.xml'))."\n";

    return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');

Route::get('/', [PostController::class, 'index'])->name('posts.index');
Route::get('/search/live', \App\Http\Controllers\LiveSearchController::class)->middleware('throttle:60,1,live-search')->name('search.live');
Route::get('/feed/latest-indicator', [PostController::class, 'latestIndicator'])->middleware('throttle:30,1,feed-indicator')->name('posts.latest-indicator');
Route::get('/yeni-ana-sayfa', [PostController::class, 'index'])->middleware('auth')->name('home.preview');
Route::get('/index.html', fn (\Illuminate\Http\Request $request) => redirect()->route('posts.index', $request->query(), 301))->name('legacy.home');
Route::get('/channels.html', fn (\Illuminate\Http\Request $request) => redirect()->route('channels.index', $request->query(), 301))->name('legacy.channels');
Route::get('/channel/{channel:slug}', fn (\Illuminate\Http\Request $request, \App\Models\Channel $channel) => redirect()->route('channels.show', ['channel' => $channel->slug] + $request->query(), 301))->name('legacy.channel');
Route::get('/last-posts.html', fn (\Illuminate\Http\Request $request) => redirect()->route('posts.latest', $request->query(), 301))->name('legacy.last-posts');
Route::get('/last-comments.html', [CommunityController::class, 'latestComments'])->middleware('auth')->name('legacy.last-comments');
Route::get('/rating-users.html', [MemberController::class, 'index'])->name('legacy.rating-users');
Route::get('/favorites.html', fn () => redirect()->route('favorites.index'))->middleware('auth')->name('legacy.favorites');
Route::get('/messenger.html', fn () => redirect()->route('messenger.index'))->middleware('auth')->name('legacy.messenger');
Route::get('/dialog.html', fn () => redirect()->route('messenger.index'))->middleware('auth')->name('legacy.dialog');
Route::get('/lostpassword.html', fn () => redirect()->route('password.request'))->middleware('guest')->name('legacy.password');
Route::get('/contacts.html', fn (\Illuminate\Http\Request $request) => redirect()->route('contacts', $request->query(), 301))->name('legacy.contacts');
Route::get('/page.html', fn () => redirect()->route('pages.show', 'about'))->name('legacy.page');
Route::get('/tagscloud.html', fn (\Illuminate\Http\Request $request) => redirect()->route('tags.index', $request->query(), 301))->name('legacy.tags');
Route::get('/tags-catalog.html', fn (\Illuminate\Http\Request $request) => redirect()->route('tags.index', $request->query(), 301))->name('legacy.tag-catalog');
Route::get('/subscriptions.html', fn () => redirect()->route('subscriptions.index'))->middleware('auth')->name('legacy.subscriptions');
Route::get('/stats.html', [StatisticsController::class, 'index'])->name('stats.index');

Route::get('/members', [MemberController::class, 'index'])->name('members.index');
Route::get('/gorevler', [TaskController::class, 'index'])->name('tasks.index');
Route::get('/koleksiyon', [CollectionController::class, 'index'])->name('collection.index');
Route::get('/site-branding/logo', [SiteBrandingController::class, 'logo'])->name('site-branding.logo');
Route::get('/site-branding/favicon', [SiteBrandingController::class, 'favicon'])->name('site-branding.favicon');
Route::get('/site-branding/share-image', [SiteBrandingController::class, 'shareImage'])->name('site-branding.share-image');
Route::get('/reels', [\App\Http\Controllers\ReelController::class, 'index'])->middleware('throttle:90,1,reels')->name('reels.index');
// Reels içi kutu (görsel, gösterim, tıklama): reklam engelleyicilerin kesmediği düz adresler
Route::get('/reels/kart/{advertisement}/gorsel', [AdvertisementController::class, 'reelsImage'])->middleware('throttle:240,1,reels-card-image')->name('reels.card.image');
Route::post('/reels/kart/{advertisement}', [AdvertisementController::class, 'trackImpression'])->middleware('throttle:120,1,reels-card-seen')->name('reels.card.seen');
Route::get('/reels/kart/{advertisement}', [AdvertisementController::class, 'click'])->middleware('throttle:60,1,reels-card-open')->name('reels.card.open');
Route::get('/reels/ses/{sound}', [\App\Http\Controllers\ReelSoundController::class, 'show'])->whereNumber('sound')->middleware('throttle:60,1,reel-sound')->name('reels.sound');
Route::get('/reels/{reel}/yorumlar', [\App\Http\Controllers\ReelInteractionController::class, 'comments'])->whereNumber('reel')->middleware('throttle:60,1,reel-comments')->name('reels.comments');
Route::get('/reels/tiktok/baglan/{source}', [\App\Http\Controllers\ReelController::class, 'tiktokConnect'])->middleware('auth')->name('reels.tiktok.connect');
Route::get('/reels/tiktok/donus', [\App\Http\Controllers\ReelController::class, 'tiktokCallback'])->middleware('auth')->name('reels.tiktok.callback');
Route::get('/last-posts', [CommunityController::class, 'latestPosts'])->name('posts.latest');
Route::get('/last-comments', [CommunityController::class, 'latestComments'])->middleware('auth')->name('comments.latest');
Route::get('/tags', [CommunityController::class, 'tags'])->name('tags.index');
Route::get('/tags/{tag}', [CommunityController::class, 'tag'])->where('tag', '.*')->name('tags.show');
Route::get('/tags-catalog/{tag}', [CommunityController::class, 'tag'])->where('tag', '.*')->name('legacy.tag');
// The short legacy privacy page duplicated the full policy; send everyone to the full one.
Route::permanentRedirect('/page/privacy', '/page/privacy-policy');
// Canonical public URL for dynamically managed site pages.
Route::get('/page/{slug}', [CommunityController::class, 'page'])
    ->where('slug', '[A-Za-z0-9_-]+')
    ->name('pages.show');

Route::get('/page/{slug}/feedback', [\App\Http\Controllers\SitePageFeedbackController::class, 'show'])
    ->where('slug', '[A-Za-z0-9_-]+')->middleware('throttle:60,1,page-feedback-show')->name('pages.feedback.show');
Route::post('/page/{slug}/feedback', [\App\Http\Controllers\SitePageFeedbackController::class, 'store'])
    ->where('slug', '[A-Za-z0-9_-]+')->middleware('throttle:15,1,page-feedback-store')->name('pages.feedback.store');

// Keep previously shared plural URLs working.
Route::get('/pages/{slug}', fn (string $slug) => redirect()->route('pages.show', ['slug' => $slug], 301))
    ->where('slug', '[A-Za-z0-9_-]+');
Route::get('/about', fn () => redirect()->route('pages.show', 'about'));
Route::get('/rules', fn () => redirect()->route('pages.show', 'rules'));
Route::get('/privacy', fn () => redirect()->route('pages.show', 'privacy-policy', 301));
Route::get('/contacts', [CommunityController::class, 'contacts'])->name('contacts');
Route::get('/shop', function () {
    abort_unless(\App\Models\ShopSetting::isPublicEnabled(), 404);
    return response()->view('pages.shop')->header('Cache-Control', 'private, no-store');
})->name('shop');
// Her yolun kendi sayacı var: il, ilçe, mahalle seçerken yapılan adres istekleri kaydetmenin sınırını tüketmesin.
Route::middleware('auth')->group(function (): void {
    Route::get('/shop/customer/addresses', [\App\Http\Controllers\ShopCustomerProfileController::class, 'addresses'])->middleware('throttle:30,1,shop-customer-addresses')->name('shop.customer.addresses');
    Route::get('/shop/customer/profile', [\App\Http\Controllers\ShopCustomerProfileController::class, 'show'])->middleware('throttle:30,1,shop-customer-profile-show')->name('shop.customer.show');
    Route::patch('/shop/customer/profile', [\App\Http\Controllers\ShopCustomerProfileController::class, 'update'])->middleware('throttle:30,1,shop-customer-profile-update')->name('shop.customer.update');
    Route::delete('/shop/customer/profile', [\App\Http\Controllers\ShopCustomerProfileController::class, 'destroy'])->middleware('throttle:30,1,shop-customer-profile-destroy')->name('shop.customer.destroy');
});
// Shop siparişleri (havale/EFT, Pro gibi ödeme kodu).
Route::get('/shop/sepet/odeme', [\App\Http\Controllers\ShopOrderController::class, 'checkout'])->name('shop.checkout');
Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::post('/shop/siparis/onizleme', [\App\Http\Controllers\ShopOrderController::class, 'preview'])->middleware('throttle:60,1,shop-order-preview')->name('shop.orders.preview');
    Route::post('/shop/siparis', [\App\Http\Controllers\ShopOrderController::class, 'store'])->middleware('throttle:10,1,shop-order-store')->name('shop.orders.store');
    Route::get('/shop/siparis/{reference}', [\App\Http\Controllers\ShopOrderController::class, 'show'])->where('reference', 'SHP-[A-Z0-9]{6}')->name('shop.orders.show');
    Route::get('/shop/profil', [\App\Http\Controllers\ShopOrderController::class, 'profile'])->name('shop.profile');
});
Route::get('/shop/{slug}', function (string $slug) {
    abort_unless(\App\Models\ShopSetting::isPublicEnabled(), 404);
    $products = collect(\App\Models\ShopSetting::productsForDisplay());
    $product = $products->get($slug);
    abort_unless(is_array($product), 404);

    $categories = config('shop.categories', []);
    $category = $categories[$product['category']];
    $related = $products->except([$slug])
        ->sortByDesc(fn (array $item) => $item['category'] === $product['category'])
        ->take(4);

    return view('pages.shop-product', compact('slug', 'product', 'category', 'related'));
})->where('slug', '[a-z0-9-]+')->name('shop.product');
Route::get('/santral', function () {
    abort_unless(\App\Models\SantralPageSetting::isPublicEnabled(), 404);
    $santralSettings = \Illuminate\Support\Facades\Schema::hasTable('santral_page_settings')
        ? \App\Models\SantralPageSetting::query()->find(1)
        : null;

    return response()->view('pages.santral', [
        'santralSettings' => $santralSettings,
    ])->header('Cache-Control', 'private, no-store');
})->name('santral');
Route::post('/contacts/code', [CommunityController::class, 'sendContactCode'])->middleware('throttle:10,1,contact-code')->name('contacts.code');
Route::post('/contacts/code/verify', [CommunityController::class, 'verifyContactCode'])->middleware('throttle:20,1,contact-verify')->name('contacts.code.verify');
Route::post('/contacts', [CommunityController::class, 'sendContact'])->middleware('throttle:5,1,contact-send')->name('contacts.send');

Route::get('/support-tickets/{supportTicket}/attachments/{index}/preview', function (SupportTicket $supportTicket, int $index) {
    abort_unless(auth()->user()?->is_admin, 403);

    $disk = Storage::disk('local');
    $path = $supportTicket->attachments[$index] ?? null;
    abort_unless($path && $disk->exists($path), 404);

    $mimeType = $disk->mimeType($path);
    abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true), 404);

    return response()->file($disk->path($path), [
        'Content-Type' => $mimeType,
        'X-Content-Type-Options' => 'nosniff',
        'Content-Disposition' => 'inline; filename="' . addslashes(basename($path)) . '"',
    ]);
})->middleware('auth')->whereNumber('index')->name('support-tickets.attachments.preview');

Route::get('/support-tickets/{supportTicket}/attachments/{index}', function (SupportTicket $supportTicket, int $index) {
    abort_unless(auth()->user()?->is_admin, 403);

    $path = $supportTicket->attachments[$index] ?? null;
    abort_unless($path && Storage::disk('local')->exists($path), 404);

    return Storage::disk('local')->download($path, basename($path));
})->middleware('auth')->whereNumber('index')->name('support-tickets.attachments.download');

// Meta geri çağrıları (Facebook Girişi > Ayarlar): Yetkiyi Kaldır ve Veri Silme İsteği.
Route::post('/auth/facebook/deauthorize', [\App\Http\Controllers\FacebookCallbackController::class, 'deauthorize'])->middleware('throttle:60,1,facebook-deauthorize')->name('oauth.facebook.deauthorize');
Route::post('/auth/facebook/data-deletion', [\App\Http\Controllers\FacebookCallbackController::class, 'dataDeletion'])->middleware('throttle:60,1,facebook-data-deletion')->name('oauth.facebook.data-deletion');
Route::get('/auth/facebook/data-deletion/{code}', [\App\Http\Controllers\FacebookCallbackController::class, 'deletionStatus'])->middleware('throttle:30,1,facebook-deletion-status')->name('oauth.facebook.deletion-status');
Route::get('/auth/x-paylasim/donus', \App\Http\Controllers\XCallbackController::class)->middleware('throttle:10,1,x-callback')->name('social.x.callback');
Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->middleware('throttle:10,1,oauth-callback')->name('oauth.callback');

Route::middleware('auth')->group(function (): void {
    // Users must be able to log out even when their email is not verified.
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/accounts/avatar', [AuthController::class, 'otherAccountAvatar'])->name('accounts.avatar');
    Route::get('/accounts/signin', [AuthController::class, 'showAccountLogin'])->name('accounts.login');
    Route::get('/accounts/auth/{provider}', [SocialAuthController::class, 'accountRedirect'])->middleware('throttle:10,1,oauth-account-redirect')->name('accounts.oauth');
    Route::post('/accounts/signin', [AuthController::class, 'addAccount'])->middleware('throttle:10,1,account-signin')->name('accounts.signin');
    Route::post('/accounts/switch', [AuthController::class, 'switchAccount'])->middleware('throttle:30,1,account-switch')->name('accounts.switch');
    Route::post('/accounts/remove', [AuthController::class, 'removeAccount'])->middleware('throttle:30,1,account-remove')->name('accounts.remove');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])->middleware('throttle:6,1,verification-send')->name('verification.send');});

Route::middleware('guest')->group(function (): void {
    Route::get('/auth/google/one-tap/challenge', [SocialAuthController::class, 'oneTapChallenge'])->middleware('throttle:10,1,one-tap-challenge')->name('oauth.google.one-tap.challenge');
    Route::post('/auth/google/one-tap', [SocialAuthController::class, 'oneTap'])->middleware('throttle:10,1,one-tap-login')->name('oauth.google.one-tap');
    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])->middleware('throttle:10,1,oauth-redirect')->name('oauth.redirect');

    Route::get('/signin', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/signin.html', [AuthController::class, 'showLogin'])->name('legacy.signin');
    Route::post('/signin', [AuthController::class, 'login'])->middleware('throttle:10,1,signin')->name('login.store');
    Route::get('/username/check', [AuthController::class, 'checkUsername'])->middleware('throttle:30,1,username-check')->name('username.check');
    Route::get('/signup', [AuthController::class, 'showRegister'])->name('register');
    Route::get('/signup.html', [AuthController::class, 'showRegister'])->name('legacy.signup');
    Route::post('/signup', [AuthController::class, 'register'])->middleware('throttle:5,1,signup')->name('register.store');
    Route::get('/signup/confirm', [AuthController::class, 'showRegistrationConfirmation'])->name('register.confirm');
    Route::post('/signup/confirm', [AuthController::class, 'confirmRegistration'])->middleware('throttle:10,1,signup-confirm')->name('register.confirm.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1,password-email')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1,password-reset')->name('password.update');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/two-factor-challenge', [AuthController::class, 'showTwoFactorChallenge'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [AuthController::class, 'verifyTwoFactorChallenge'])->middleware('throttle:10,1,two-factor-challenge')->name('two-factor.challenge.verify');
});

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::post('/notifications/push-subscriptions', [NotificationController::class, 'storePushSubscription'])->middleware('throttle:10,1,push-subscribe')->name('notifications.push-subscriptions.store');
    Route::delete('/notifications/push-subscriptions', [NotificationController::class, 'destroyPushSubscription'])->middleware('throttle:10,1,push-unsubscribe')->name('notifications.push-subscriptions.destroy');
    Route::get('/gorevler/{taskKey}/video', [TaskController::class, 'video'])->where('taskKey', '[A-Za-z0-9_-]{1,120}')->name('tasks.video');
    Route::post('/gorevler/{taskKey}/katil', [TaskController::class, 'submit'])->middleware('throttle:10,1,tasks-submit')->where('taskKey', '[A-Za-z0-9_-]{1,120}')->name('tasks.submit');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->middleware('throttle:30,1,notifications-feed')->name('notifications.feed');
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/unread-all', [NotificationController::class, 'markAllUnread'])->name('notifications.unread-all');
    Route::delete('/notifications', [NotificationController::class, 'destroyAll'])->name('notifications.destroy-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.mark-read');
    Route::post('/notifications/{notification}/unread', [NotificationController::class, 'markUnread'])->name('notifications.mark-unread');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::post('/presence/ping', function () {
        auth()->user()->forceFill(['last_seen_at' => now()])->saveQuietly();

        return response()->noContent();
    })->middleware('throttle:2,1,presence-ping')->name('presence.ping');

    Route::get('/following', [CommunityController::class, 'following'])->name('community.following');
    Route::post('/last-comments/moderate', [CommunityController::class, 'moderateLatestComments'])->name('comments.moderate');
    Route::get('/subscriptions', [CommunityController::class, 'subscriptions'])->name('subscriptions.index');
    Route::get('/favorites', [CommunityController::class, 'favorites'])->name('favorites.index');
    Route::post('/users/{target}/follow', [CommunityController::class, 'toggleFollow'])->middleware('throttle:30,1,users-follow')->name('users.follow');
    Route::post('/users/{target}/report', [CommunityController::class, 'reportProfile'])->middleware('throttle:5,10,users-report')->name('users.report');
    Route::post('/channels/{channel:slug}/subscribe', [CommunityController::class, 'toggleChannelSubscription'])->middleware('throttle:30,1,channels-subscribe')->name('channels.subscribe');
    Route::post('/users/{recipient}/message', [CommunityController::class, 'startConversation'])->middleware('throttle:20,1,messenger-start')->name('messenger.start');

    Route::get('/messenger', [CommunityController::class, 'messenger'])->name('messenger.index');
    Route::get('/messenger/gifs/search', [CommunityController::class, 'searchGifs'])->middleware('throttle:30,1,messenger-gifs')->name('messenger.gifs.search');
    Route::get('/messenger/{conversation}/messages/{message}/attachment', [CommunityController::class, 'downloadMessageAttachment'])->name('messenger.messages.attachment');
    Route::post('/messenger/{conversation}/action', [CommunityController::class, 'conversationAction'])->middleware('throttle:30,1,messenger-action')->name('messenger.conversations.action');
    Route::get('/messenger/{conversation}', [CommunityController::class, 'showConversation'])->name('messenger.show');
    Route::post('/messenger/{conversation}/messages', [CommunityController::class, 'sendMessage'])->middleware('throttle:30,1,messages-store')->name('messenger.messages.store');
    Route::patch('/messenger/{conversation}/messages/{message}', [CommunityController::class, 'updateMessage'])->middleware('throttle:30,1,messages-update')->name('messenger.messages.update');
    Route::delete('/messenger/{conversation}/messages/{message}', [CommunityController::class, 'deleteMessage'])->middleware('throttle:30,1,messages-delete')->name('messenger.messages.delete');

    Route::post('/posts/{post:slug}/bookmark', [CommunityController::class, 'toggleBookmark'])->middleware('throttle:30,1,bookmarks')->name('posts.bookmarks.toggle');
    Route::get('/posts/{post:slug}/repost', [PostInteractionController::class, 'quoteForm'])->name('posts.reposts.create');
    Route::post('/posts/{post:slug}/repost', [PostInteractionController::class, 'repost'])->middleware('throttle:20,1,reposts')->name('posts.reposts.toggle');
    Route::post('/posts/{post:slug}/hide', [PostReportController::class, 'hide'])->middleware('throttle:30,1,post-hide')->name('posts.hide');
    Route::post('/posts/{post:slug}/report', [PostReportController::class, 'store'])->middleware('throttle:5,10,posts-report')->name('posts.report');
    Route::get('/advertisements', [AdvertisementController::class, 'index'])->name('advertisements.index');
    Route::get('/advertisements/create', [AdvertisementController::class, 'create'])->name('advertisements.create');
    Route::get('/advertisements/{advertisement}/edit', [AdvertisementController::class, 'edit'])->name('advertisements.edit');
    Route::put('/advertisements/{advertisement}', [AdvertisementController::class, 'update'])->middleware('throttle:10,1,advertisements-update')->name('advertisements.update');
    Route::post('/advertisements', [AdvertisementController::class, 'store'])->middleware('throttle:5,1,advertisements-store')->name('advertisements.store');

    Route::get('/composer/tag-suggestions', [PostController::class, 'tagSuggestions'])->middleware('throttle:90,1,tag-suggestions')->name('posts.tag-suggestions');
    Route::post('/composer/remote-image', \App\Http\Controllers\RemoteImageController::class)->middleware('throttle:20,1,remote-image')->name('posts.remote-image');
    Route::get('/collaborations/suggestions', [\App\Http\Controllers\PostCollaborationController::class, 'suggestions'])->middleware('throttle:60,1,collaboration-suggestions')->name('collaborations.suggestions');
    Route::get('/yazar-araclari/baglanti-onerileri', [\App\Http\Controllers\PostToolsController::class, 'linkSuggestions'])->middleware('throttle:60,1,post-link-suggestions')->name('posts.link-suggestions');
    Route::get('/posts/{post:slug}/revisions/{revision}', [\App\Http\Controllers\PostToolsController::class, 'revision'])->whereNumber('revision')->middleware('throttle:60,1,post-revision')->name('posts.revision');
    Route::get('/collaborations', [\App\Http\Controllers\PostCollaborationController::class, 'index'])->name('collaborations.index');
    Route::post('/posts/{post:slug}/collaborators', [\App\Http\Controllers\PostCollaborationController::class, 'invite'])->middleware('throttle:5,1,collaboration-invite')->name('collaborations.invite');
    Route::post('/posts/{post:slug}/collaborators/respond', [\App\Http\Controllers\PostCollaborationController::class, 'respond'])->middleware('throttle:15,1,collaboration-respond')->name('collaborations.respond');
    Route::delete('/posts/{post:slug}/collaborators/{collaborator}', [\App\Http\Controllers\PostCollaborationController::class, 'remove'])->whereNumber('collaborator')->name('collaborations.remove');
    Route::post('/posts/{post:slug}/collaborators/{collaborator}/role', [\App\Http\Controllers\PostCollaborationController::class, 'role'])->whereNumber('collaborator')->middleware('throttle:30,1,collaboration-role')->name('collaborations.role');
    Route::get('/taslaklar', [PostController::class, 'drafts'])->name('posts.drafts');
    Route::get('/istatistiklerim', [\App\Http\Controllers\AuthorStatisticsController::class, 'index'])->name('author-statistics.index');
    Route::post('/etiketler/{tag}/takip', [\App\Http\Controllers\TagFollowController::class, 'toggle'])->middleware('throttle:30,1,tag-follow')->name('tags.follow');
    Route::post('/posts/{post:slug}/poll/vote', [\App\Http\Controllers\PostPollController::class, 'vote'])->middleware('throttle:30,1,poll-vote')->name('posts.poll.vote');
    Route::post('/favorites/folders', [\App\Http\Controllers\BookmarkFolderController::class, 'store'])->middleware('throttle:20,1,bookmark-folders-store')->name('favorites.folders.store');
    Route::patch('/favorites/folders/{folder}', [\App\Http\Controllers\BookmarkFolderController::class, 'update'])->middleware('throttle:30,1,bookmark-folders-update')->name('favorites.folders.update');
    Route::delete('/favorites/folders/{folder}', [\App\Http\Controllers\BookmarkFolderController::class, 'destroy'])->middleware('throttle:20,1,bookmark-folders-destroy')->name('favorites.folders.destroy');
    Route::get('/favorites/folders/choices', [\App\Http\Controllers\BookmarkFolderController::class, 'choices'])->middleware('throttle:120,1,bookmark-folders-choices')->name('favorites.folders.choices');
    Route::post('/reels/{reel}/kaydet/klasor', [\App\Http\Controllers\BookmarkFolderController::class, 'moveReel'])->whereNumber('reel')->middleware('throttle:60,1,reel-save-folder')->name('reels.save.folder');
    Route::post('/posts/{post:slug}/bookmark/folder', [\App\Http\Controllers\BookmarkFolderController::class, 'move'])->middleware('throttle:60,1,bookmark-folders-move')->name('posts.bookmarks.folder');
    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [PostController::class, 'store'])->middleware('throttle:10,1,posts-store')->name('posts.store');

    Route::get('/posts/{post:slug}/edit', [PostController::class, 'edit'])->name('posts.edit');
    Route::patch('/posts/{post:slug}', [PostController::class, 'update'])->name('posts.update');
    Route::post('/posts/{post:slug}/pin', [PostController::class, 'togglePin'])->middleware('throttle:20,1,post-pin')->name('posts.pin');
    Route::delete('/posts/{post:slug}', [PostController::class, 'destroy'])->middleware('throttle:10,1,posts-destroy')->name('posts.destroy');

    Route::get('/settings/social/{provider}/redirect', [SocialAuthController::class, 'linkRedirect'])->middleware('throttle:10,1,oauth-link')->name('oauth.link.redirect');
    Route::delete('/settings/social/{provider}', [SocialAuthController::class, 'unlink'])->middleware('throttle:10,1,oauth-unlink')->name('oauth.unlink');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');

    // Yönetici: OgraFi e-posta şablonunun tarayıcıda önizlemesi.
    Route::get('/mail-onizleme', function () {
        abort_unless(auth()->user()?->is_admin, 403);
        $user = auth()->user();

        return \App\Mail\OgrafiMail::make('Yazın yayında')
            ->eyebrow('Yeni bildirim')
            ->heading('Yazın yayınlandı')
            ->greeting('Merhaba '.$user->displayName().',')
            ->line('"Göbekli Tepe: 12.000 yıllık tapınak" başlıklı yazın topluluğa açıldı. Okurların yorumlarını ve tepkilerini bildirimlerinden takip edebilirsin.')
            ->panel(['Kanal' => 'Tarih', 'Yayın tarihi' => now()->locale('tr')->translatedFormat('d F Y, H:i'), 'Durum' => 'Yayında'], 'Yazı bilgileri')
            ->action('Yazıyı görüntüle', url('/'))
            ->outro('Bu e-postayı, yazıların yayınlandığında haber almayı seçtiğin için aldın.');
    })->name('mail.preview');
    Route::get('/settings/two-factor', fn () => redirect()->route('settings.edit', ['tab' => 'security']))->name('settings.two-factor');
    Route::get('/setting.html', [SettingsController::class, 'edit'])->name('settings.legacy');
    Route::patch('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::post('/settings/profile/note', [ProfileController::class, 'updateNote'])->middleware('throttle:10,1,profile-note')->name('profiles.note.update');
    Route::delete('/settings/profile/note', [ProfileController::class, 'deleteNote'])->middleware('throttle:10,1,profile-note-delete')->name('profiles.note.delete');
    Route::patch('/settings/username', [SettingsController::class, 'updateUsername'])->name('settings.username.update');
    Route::patch('/settings/preferences', [SettingsController::class, 'updatePreferences'])->name('settings.preferences.update');
    Route::patch('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password.update');
    Route::patch('/settings/email', [SettingsController::class, 'updateEmail'])->name('settings.email.update');
    Route::post('/settings/two-factor', [SettingsController::class, 'startTwoFactor'])->name('settings.two-factor.start');
    Route::post('/settings/two-factor/confirm', [SettingsController::class, 'confirmTwoFactor'])->middleware('throttle:10,1,two-factor-confirm')->name('settings.two-factor.confirm');
    Route::delete('/settings/two-factor', [SettingsController::class, 'disableTwoFactor'])->middleware('throttle:10,1,two-factor-disable')->name('settings.two-factor.disable');
    Route::post('/settings/verification', [SettingsController::class, 'requestVerification'])->name('settings.verification.request');
    Route::delete('/settings/verification', [SettingsController::class, 'cancelVerification'])->name('settings.verification.cancel');
    Route::delete('/settings/blocked-users/{blockedUser}', [SettingsController::class, 'unblockUser'])->name('settings.blocked-users.destroy');
    Route::delete('/settings/account', [SettingsController::class, 'destroy'])->name('settings.account.destroy');

    Route::post('/users/{blockedUser}/block', [SettingsController::class, 'blockUser'])->name('users.block');

    Route::post('/reels/ses/{sound}', [\App\Http\Controllers\ReelSoundController::class, 'store'])->whereNumber('sound')->middleware('throttle:10,1,reel-sound-store')->name('reels.sound.store');
    Route::post('/reels/ses/{sound}/izin', [\App\Http\Controllers\ReelSoundController::class, 'permission'])->whereNumber('sound')->middleware('throttle:20,1,reel-sound-permission')->name('reels.sound.permission');
    Route::post('/reels/{reel}/kaydet', [\App\Http\Controllers\ReelInteractionController::class, 'save'])->whereNumber('reel')->middleware('throttle:30,1,reel-save')->name('reels.save');
    Route::post('/reels/{reel}/begen', [\App\Http\Controllers\ReelInteractionController::class, 'like'])->whereNumber('reel')->middleware('throttle:30,1,reel-like')->name('reels.like');
    Route::post('/reels/{reel}/yorumlar', [\App\Http\Controllers\ReelInteractionController::class, 'comment'])->whereNumber('reel')->middleware('throttle:10,1,reel-comments-store')->name('reels.comments.store');
    Route::post('/reels/yorumlar/{comment}/begen', [\App\Http\Controllers\ReelInteractionController::class, 'likeComment'])->whereNumber('comment')->middleware('throttle:60,1,reel-comment-like')->name('reels.comments.like');
    Route::post('/reels/yorumlar/{comment}/sabitle', [\App\Http\Controllers\ReelInteractionController::class, 'pinComment'])->whereNumber('comment')->middleware('throttle:20,1,reel-comment-pin')->name('reels.comments.pin');
    Route::delete('/reels/yorumlar/{comment}', [\App\Http\Controllers\ReelInteractionController::class, 'destroyComment'])->whereNumber('comment')->middleware('throttle:30,1,reel-comments-destroy')->name('reels.comments.destroy');
    Route::post('/posts/{post:slug}/comments', [PostInteractionController::class, 'comment'])->middleware('throttle:10,1,comments-store')->name('posts.comments.store');
    Route::patch('/posts/{post:slug}/comments/{comment}', [PostInteractionController::class, 'updateComment'])->middleware('throttle:10,1,comments-update')->name('posts.comments.update');
    Route::post('/posts/{post:slug}/comments/moderate', [PostInteractionController::class, 'moderateComments'])->name('posts.comments.moderate');
    Route::post('/posts/{post:slug}/comments/{comment}/pin', \App\Http\Controllers\CommentPinController::class)->whereNumber('comment')->middleware('throttle:20,1,comments-pin')->name('posts.comments.pin');
    Route::post('/posts/{post:slug}/comments/{comment}/reactions/like', [PostInteractionController::class, 'reactToComment'])->middleware('throttle:30,1,comment-reactions')->name('posts.comments.reactions.like');
    Route::post('/posts/{post:slug}/summary', \App\Http\Controllers\PostSummaryController::class)->middleware('throttle:6,1,post-summary')->name('posts.summary');
    Route::get('/posts/{post:slug}/reaction-viewers', [\App\Http\Controllers\ReactionViewerController::class, 'index'])->middleware('throttle:60,1,reaction-viewers')->name('posts.reaction-viewers');
    Route::get('/posts/{post:slug}/comments/{comment}/reaction-viewers', [\App\Http\Controllers\ReactionViewerController::class, 'index'])->middleware('throttle:60,1,comment-reaction-viewers')->name('comments.reaction-viewers');
    Route::post('/posts/{post:slug}/reactions/{type}', [PostInteractionController::class, 'react'])->whereIn('type', ['like', 'dislike'])->middleware('throttle:30,1,post-reactions')->name('posts.reactions.store');

    Route::post('/admin/site-branding/logo', [SiteBrandingController::class, 'updateLogo'])->middleware('throttle:10,1,branding-logo')->name('admin.site-branding.logo.update');
    Route::post('/admin/site-branding/favicon', [SiteBrandingController::class, 'updateFavicon'])->middleware('throttle:10,1,branding-favicon')->name('admin.site-branding.favicon.update');
});

Route::post('/advertisements/{advertisement}/impression', [AdvertisementController::class, 'trackImpression'])->middleware('throttle:120,1,advertisements-impression')->name('advertisements.impression');
Route::get('/advertisements/{advertisement}', [AdvertisementController::class, 'show'])->name('advertisements.show');
Route::post('/advertisements/{advertisement}/read', [AdvertisementController::class, 'trackRead'])->middleware('throttle:10,1,advertisements-read')->name('advertisements.read');
Route::get('/advertisements/{advertisement}/click', [AdvertisementController::class, 'click'])->middleware('throttle:60,1,advertisements-click')->name('advertisements.click');
Route::get('/posts/{post:slug}/edit-history', [PostController::class, 'editHistory'])->middleware('throttle:60,1,edit-history')->name('posts.edit-history');
Route::get('/posts/{post:slug}', [PostController::class, 'show'])->name('posts.show');
// Only redirect legacy article URLs when their exact public counterpart exists.
Route::get('/tr/{slug}', function (string $slug) {
    $post = \App\Models\Post::query()->published()
        ->where('posts.audience', 'public')->whereNull('advertisement_id')
        ->where('is_adult', false)->where('slug', $slug)->firstOrFail(['slug']);

    return redirect()->route('posts.show', ['post' => $post->slug], 301);
})->name('legacy.post');
Route::get('/pwa/icon-192.png', fn () => redirect()->route('pwa.icon', ['icon' => '192'], 301));
Route::get('/pwa/icon-512.png', fn () => redirect()->route('pwa.icon', ['icon' => '512'], 301));
Route::get('/channels', [ChannelController::class, 'index'])->name('channels.index');
Route::get('/channels/create', [ChannelController::class, 'create'])->middleware('auth')->name('channels.create');
Route::get('/channels/{channel:slug}/edit', [ChannelController::class, 'edit'])->middleware('auth')->name('channels.edit');
Route::patch('/channels/{channel:slug}', [ChannelController::class, 'update'])->middleware(['auth', 'throttle:10,1,channels-update'])->name('channels.update');
Route::post('/channels', [ChannelController::class, 'store'])->middleware(['auth', 'throttle:10,1,channels-store'])->name('channels.store');
Route::get('/channels/{channel:slug}', [ChannelController::class, 'show'])->name('channels.show');
Route::get('/@{identifier}/kaydedilenler/{folder}', [\App\Http\Controllers\BookmarkFolderController::class, 'show'])->where('folder', '[A-Za-z0-9-]+')->name('favorites.folders.public');
Route::match(['get', 'post'], '/bulten/ayril/{user}', function (\Illuminate\Http\Request $request, int $user) {
    $record = \App\Models\User::query()->findOrFail($user);
    $preferences = $record->notification_preferences ?? [];
    $preferences['weekly_digest'] = false;
    $record->forceFill(['notification_preferences' => $preferences])->save();
    if ($request->isMethod('post')) return response()->noContent();

    return redirect()->route('posts.index')->with('status', 'Haftalık özet e-postalarından ayrıldın. İstersen Ayarlar > Bildirimler\'den yeniden açabilirsin.');
})->middleware(['signed', 'throttle:20,1,digest-unsubscribe'])->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)->name('digest.unsubscribe');
Route::get('/seri/{series}', [\App\Http\Controllers\PostSeriesController::class, 'show'])->where('series', '[A-Za-z0-9-]+')->name('series.show');
Route::post('/posts/{post:slug}/okundu', [\App\Http\Controllers\PostReadController::class, 'store'])->middleware('throttle:30,1,post-read')->name('posts.read');
Route::get('/@{identifier}/koleksiyon', [CollectionController::class, 'show'])->name('collection.user');
Route::get('/@{identifier}', [ProfileController::class, 'show'])->name('profiles.show');
Route::get('/users/{identifier}', [ProfileController::class, 'show'])->name('profiles.legacy');

require __DIR__.'/google-drive.php';

// Keep the normal web session and layout available for unknown browser URLs.
Route::fallback(fn () => abort(404))->name('errors.not-found');
