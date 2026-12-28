<?php

namespace App\Http\Controllers;

use App\Filament\Pages\ReelManagement;
use App\Models\ReelSource;
use App\Services\ReelImporter;
use App\Support\AdContentSafety;
use App\Support\ReelFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReelController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $page = max(1, min(100, $request->integer('sayfa', 1)));
        ['items' => $items, 'more' => $more] = ReelFeed::page($request->user(), $page);

        if ($request->expectsJson()) {
            return response()->json(['html' => view('reels._items', ['items' => $items])->render(), 'more' => $more && $page < 100]);
        }

        // Paylaşılan bağlantı (?r=post-12) o videoyla açılır, ardından akış devam eder.
        $shared = $request->filled('r') ? ReelFeed::find($request->user(), $request->string('r')->toString()) : null;
        if ($shared) $items = $items->reject(fn (array $item) => $item['key'] === $shared['key'])->prepend($shared)->values();

        $ads = AdContentSafety::reelsCampaigns();

        return view('reels.index', compact('items', 'more', 'page', 'ads'));
    }

    /** Yönetici, TikTok hesabına video listesini okuma izni verir (Login Kit). */
    public function tiktokConnect(Request $request, ReelSource $source): RedirectResponse
    {
        abort_unless($request->user()?->is_admin, 403);
        abort_unless($source->platform === 'tiktok' && filled($source->client_key), 404);
        $state = Str::random(40);
        $request->session()->put('reels.tiktok', ['state' => $state, 'source' => $source->id]);

        return redirect()->away('https://www.tiktok.com/v2/auth/authorize/?'.http_build_query([
            'client_key' => $source->client_key, 'scope' => 'user.info.basic,video.list', 'response_type' => 'code',
            'redirect_uri' => route('reels.tiktok.callback'), 'state' => $state,
        ]));
    }

    public function tiktokCallback(Request $request, ReelImporter $importer): RedirectResponse
    {
        abort_unless($request->user()?->is_admin, 403);
        $pending = $request->session()->pull('reels.tiktok');
        $state = $request->query('state');
        abort_unless(is_array($pending) && is_string($state) && hash_equals($pending['state'], $state), 403);

        $source = ReelSource::query()->findOrFail($pending['source']);
        try {
            if (! is_string($code = $request->query('code'))) throw new \RuntimeException('TikTok izni verilmedi.');
            $importer->tiktokAuthorize($source, $code, route('reels.tiktok.callback'));
            $importer->fetchSource($source);
        } catch (\Throwable $exception) {
            $source->forceFill(['last_error' => $exception::class === \RuntimeException::class ? $exception->getMessage() : 'TikTok\'a bağlanılamadı.'])->save();
        }

        return redirect(ReelManagement::getUrl(panel: 'admin'));
    }
}
