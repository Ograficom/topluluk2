<?php

namespace App\Console\Commands;

use App\Http\Controllers\PostController;
use App\Models\Advertisement;
use App\Models\SiteSetting;
use App\Support\AdContentSafety;
use App\Support\SidebarWidgets;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as PageView;

class CheckAdvertisementVisibility extends Command
{
    protected $signature = 'ads:check';

    protected $description = 'Inspect homepage ad eligibility for a guest without serving or counting ads';

    public function handle(): int
    {
        $request = request();
        $route = Route::getRoutes()->getByName('posts.index');
        if (! $route) {
            $this->error('Homepage route not found.');
            return self::FAILURE;
        }
        $request->setRouteResolver(fn () => $route);
        View::share('redesign', (bool) config('redesign.enabled'));

        $page = app(PostController::class)->index($request);
        if (! $page instanceof PageView) {
            $this->error('Homepage did not return a view.');
            return self::FAILURE;
        }

        $data = $page->getData();
        AdContentSafety::prepare($data['posts'] ?? [], $data['similarPosts'] ?? []);
        $this->table(['Kontrol', 'Sonuç'], [
            ['Ana sayfa uygunluğu (ziyaretçi)', AdContentSafety::decision()],
            ['Sağ reklam widget ayarı', SidebarWidgets::states(SiteSetting::current())['advertisement'] ? 'açık' : 'kapalı'],
            ['Google CMP yapılandırma işareti', config('advertising.google_cmp_configured', false) ? 'açık' : 'kapalı'],
        ]);

        $ads = Advertisement::query()->with('post')->latest('id')->limit(30)->get();
        $rows = [];
        foreach ($ads as $ad) {
            $request->cookies->remove('ografi_cookie_consent');
            $withoutConsent = AdContentSafety::campaignDecision($ad, 'sidebar');
            // Hypothetical local consent for diagnosis only; no page rendering or ad requests.
            $request->cookies->set('ografi_cookie_consent', json_encode([
                'version' => 2,
                'categories' => ['marketing' => true],
                'updatedAt' => now()->toIso8601String(),
            ]));
            $withConsent = AdContentSafety::campaignDecision($ad, 'sidebar');
            $rows[] = [$ad->id, $ad->status, $ad->show_in_sidebar_widget ? 'açık' : 'kapalı',
                $ad->show_above_header ? 'açık' : 'kapalı', AdContentSafety::isGoogle($ad) ? 'Google' : (filled($ad->html_code) ? 'HTML' : 'Görsel/metin'),
                $withoutConsent, $withConsent];
        }
        $request->cookies->remove('ografi_cookie_consent');
        $this->table(['ID', 'Durum', 'Sağ', 'Üst', 'Tür', 'Sağ / izinsiz', 'Sağ / varsayımsal izin'], $rows);
        $this->line('Bu komut reklam yayınlamaz veya gösterim saymaz; CMP işareti sertifika doğrulaması değildir.');

        return self::SUCCESS;
    }
}
