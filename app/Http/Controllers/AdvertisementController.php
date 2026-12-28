<?php

namespace App\Http\Controllers;

use App\Models\Advertisement;
use App\Models\AdvertisementEvent;
use App\Models\SiteSetting;
use App\Models\User;
use App\Notifications\SiteActivityNotification;
use App\Services\AdminNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdvertisementController extends Controller
{
    public function index(Request $request): View
    {
        $ads = $request->user()->advertisements()->with(['user', 'post'])->latest()->paginate(15);
        $events = Schema::hasTable('advertisement_events')
            ? AdvertisementEvent::query()
                ->whereIn('advertisement_id', $ads->getCollection()->pluck('id'))
                ->get()
                ->groupBy('advertisement_id')
            : collect();

        foreach ($ads as $ad) {
            $adEvents = $events->get($ad->id, collect());
            $impressions = $adEvents->where('event_type', 'impression');
            $clicks = $adEvents->whereIn('event_type', ['click', 'card_click']);
            $outboundClicks = $adEvents->where('event_type', 'click');
            $cardClicks = $adEvents->where('event_type', 'card_click');
            $analytics = [
                'impressions' => (int) $ad->impressions,
                'detail_views' => $adEvents->where('event_type', 'detail')->count(),
                'clicks' => (int) $ad->clicks + $cardClicks->count(),
                'card_clicks' => $cardClicks->count(),
                'outbound_clicks' => (int) $ad->clicks,
                'reads' => $adEvents->where('event_type', 'read')->count(),
                'read_seconds' => (int) $adEvents->where('event_type', 'read')->sum('seconds'),
                'returns' => $adEvents->where('event_type', 'return')->count(),
                'members' => $impressions->whereNotNull('user_id')->unique('user_id')->count(),
                'visitors' => $impressions->whereNull('user_id')->unique('visitor_token')->count(),
                'member_clicks' => $clicks->whereNotNull('user_id')->count(),
                'visitor_clicks' => $clicks->whereNull('user_id')->count(),
            ];
            $analytics['ctr'] = $analytics['impressions'] > 0
                ? round(($analytics['clicks'] / $analytics['impressions']) * 100, 2)
                : 0;
            $analytics['timeline'] = collect(range(13, 0))->map(function (int $daysAgo) use ($adEvents): array {
                $date = now()->subDays($daysAgo)->toDateString();
                $dayEvents = $adEvents->filter(fn ($event) => $event->created_at->toDateString() === $date);

                return [
                    'date' => now()->subDays($daysAgo)->format('d.m'),
                    'impressions' => $dayEvents->where('event_type', 'impression')->count(),
                    'clicks' => $dayEvents->whereIn('event_type', ['click', 'card_click'])->count(),
                ];
            })->values();
            $ad->setAttribute('analytics', $analytics);
        }

        return view('advertisements.index', compact('ads'));
    }

    public function trackImpression(Request $request, Advertisement $advertisement): \Illuminate\Http\Response
    {
        abort_unless(Advertisement::query()->whereKey($advertisement->id)->deliverable()->exists(), 404);

        AdvertisementEvent::record($advertisement, $request, 'impression');

        return response()->noContent();
    }

    /** Reels kutusunun görseli; depodaki "advertisements" klasörünün adresi engelleyicilere takılır. */
    public function reelsImage(Advertisement $advertisement): \Symfony\Component\HttpFoundation\Response
    {
        abort_unless($advertisement->show_in_reels && $advertisement->imageUrl()
            && Advertisement::query()->whereKey($advertisement->id)->deliverable()->exists(), 404);

        return Storage::disk('public')->response($advertisement->image_path, 'gorsel', ['Cache-Control' => 'public, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function create(): View
    {
        abort_unless(SiteSetting::advertisementCreationEnabled(), 404);
        $dailyPrice = (float) (SiteSetting::current()?->advertisement_daily_price ?? 200);

        return view('advertisements.create', compact('dailyPrice'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(SiteSetting::advertisementCreationEnabled(), 404);

        $data = $request->validate([
            'advertiser_company_name' => ['required', 'string', 'max:255'],
            'html_code' => ['nullable', 'string', 'max:30000'],
            'title' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'placement' => ['nullable', 'in:site,reels'],
            'image' => ['required_if:placement,reels', 'nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            'video_url' => ['nullable', 'url', 'max:2048', 'starts_with:https://'],
            'target_url' => ['nullable', 'url', 'max:2048', 'starts_with:https://'],
            'button_text' => ['nullable', 'string', 'max:40'],
            'starts_at' => ['required', 'date', 'after_or_equal:today'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ], [
            'image.required_if' => 'Reels içi reklam için bir görsel seçmelisin.',
            'starts_at.after_or_equal' => 'Yayın başlangıcı bugünden önce olamaz.',
            'ends_at.after' => 'Yayın bitişi, yayın başlangıcından sonra olmalıdır.',
        ]);

        $startsAt = Carbon::parse($data['starts_at'], 'Europe/Istanbul')->utc();
        $endsAt = Carbon::parse($data['ends_at'], 'Europe/Istanbul')->utc();
        $durationDays = max(1, (int) ceil($startsAt->diffInMinutes($endsAt) / 1440));
        $dailyPrice = (float) (SiteSetting::current()?->advertisement_daily_price ?? 200);
        $totalPrice = round($durationDays * $dailyPrice, 2);

        $image = $request->file('image')?->store('advertisements', 'public');

        $advertisement = $request->user()->advertisements()->create(array_merge([
            'advertiser_company_name' => $data['advertiser_company_name'],
            'html_code' => $data['html_code'] ?? null,
            'title' => $data['title'] ?? '',
            'description' => $data['description'] ?? '',
            'image_path' => $image,
            'video_url' => $data['video_url'] ?? null,
            'target_url' => $data['target_url'] ?? '',
            'button_text' => $data['button_text'] ?: 'Daha fazla bilgi al',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'total_budget' => $totalPrice,
            'daily_budget' => $dailyPrice,
            'billing_type' => 'paid',
            'payment_status' => 'pending',
            'status' => 'pending',
        ], $this->placement($data['placement'] ?? null)));

        AdminNotificationService::sendToAdmins(
            'Yeni reklam başvurusu',
            $request->user()->displayName().' yeni bir reklam gönderdi'.(filled($advertisement->title) ? ': '.$advertisement->title : '.'),
            \App\Filament\Resources\Advertisements\AdvertisementResource::getUrl(),
        );

        return redirect()->route('advertisements.index')
            ->with('status', 'Reklam başvurun alındı. Yönetici onayı ve ödeme kontrolünden sonra yayınlanacak.');
    }

    public function edit(Request $request, Advertisement $advertisement): View
    {
        abort_unless($this->canEdit($request->user(), $advertisement), 403);
        $dailyPrice = (float) (SiteSetting::current()?->advertisement_daily_price ?? 200);

        return view('advertisements.edit', compact('advertisement', 'dailyPrice'));
    }

    public function update(Request $request, Advertisement $advertisement): RedirectResponse
    {
        abort_unless($this->canEdit($request->user(), $advertisement), 403);

        $data = $request->validate([
            'advertiser_company_name' => ['required', 'string', 'max:255'],
            'html_code' => ['nullable', 'string', 'max:30000'],
            'title' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'placement' => ['nullable', 'in:site,reels'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'video_url' => ['nullable', 'url', 'max:2048', 'starts_with:https://'],
            'target_url' => ['nullable', 'url', 'max:2048', 'starts_with:https://'],
            'button_text' => ['nullable', 'string', 'max:40'],
            'starts_at' => ['required', 'date', 'after_or_equal:today'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $reels = ($data['placement'] ?? null) === 'reels';
        if ($reels && ! $request->hasFile('image') && (! $advertisement->image_path || $request->boolean('remove_image'))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['image' => 'Reels içi reklam için bir görsel seçmelisin.']);
        }

        $image = $advertisement->image_path;
        if ($request->boolean('remove_image') && $image) {
            Storage::disk('public')->delete($image);
            $image = null;
        }
        if ($request->hasFile('image')) {
            if ($image) Storage::disk('public')->delete($image);
            $image = $request->file('image')->store('advertisements', 'public');
        }

        $startsAt = Carbon::parse($data['starts_at'], 'Europe/Istanbul')->utc();
        $endsAt = Carbon::parse($data['ends_at'], 'Europe/Istanbul')->utc();
        $days = max(1, (int) ceil($startsAt->diffInMinutes($endsAt) / 1440));
        $dailyPrice = (float) (SiteSetting::current()?->advertisement_daily_price ?? 200);

        $advertisement->update(array_merge([
            'advertiser_company_name' => $data['advertiser_company_name'],
            'html_code' => $data['html_code'] ?? null,
            'title' => $data['title'] ?? '',
            'description' => $data['description'] ?? '',
            'image_path' => $image,
            'video_url' => $data['video_url'] ?? null,
            'target_url' => $data['target_url'] ?? '',
            'button_text' => $data['button_text'] ?: 'Daha fazla bilgi al',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'daily_budget' => $dailyPrice,
            'total_budget' => round($days * $dailyPrice, 2),
            'status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
        ], $this->placement($data['placement'] ?? null, $advertisement)));

        // An admin editing someone else's ad lands where it can be approved again.
        if (! $request->user()->is($advertisement->user)) {
            return redirect(\App\Filament\Resources\Advertisements\AdvertisementResource::getUrl('edit', ['record' => $advertisement]))
                ->with('status', 'Reklam güncellendi ve yeniden onay bekliyor.');
        }

        return redirect()->route('advertisements.index')
            ->with('status', 'Reklamın güncellendi ve yeniden yönetici onayına gönderildi.');
    }

    public function show(Request $request, Advertisement $advertisement): View
    {
        $isOwner = $request->user()?->is($advertisement->user);
        abort_unless($isOwner || Advertisement::query()->whereKey($advertisement->id)->deliverable()->exists(), 404);

        $advertisement->load(['user', 'post']);
        if (! $isOwner && ! $request->user()?->is_admin) {
            AdvertisementEvent::record($advertisement, $request, 'detail');
            if ($request->query('source') === 'feed') {
                AdvertisementEvent::record($advertisement, $request, 'card_click');
            }
        }

        if (Schema::hasTable('advertisement_events')) {
            $visitorToken = hash('sha256', $request->session()->getId());
            $lastClick = AdvertisementEvent::query()->where('advertisement_id', $advertisement->id)
                ->where('visitor_token', $visitorToken)->where('event_type', 'click')->latest()->first();
            $lastReturn = AdvertisementEvent::query()->where('advertisement_id', $advertisement->id)
                ->where('visitor_token', $visitorToken)->where('event_type', 'return')->latest()->first();

            if (! $isOwner && ! $request->user()?->is_admin && $lastClick && (! $lastReturn || $lastClick->created_at->gt($lastReturn->created_at))) {
                AdvertisementEvent::record($advertisement, $request, 'return');
            }
        }

        return view('advertisements.show', compact('advertisement'));
    }

    public function trackRead(Request $request, Advertisement $advertisement): \Illuminate\Http\Response
    {
        abort_unless(Advertisement::query()->whereKey($advertisement->id)->deliverable()->exists(), 404);

        $sessionKey = 'advertisement_read_'.$advertisement->id;
        if (! $request->session()->has($sessionKey)) {
            $seconds = (int) $request->validate(['seconds' => ['required', 'integer', 'min:15', 'max:3600']])['seconds'];
            AdvertisementEvent::record($advertisement, $request, 'read', $seconds);
            $request->session()->put($sessionKey, true);
        }

        return response()->noContent();
    }

    public function click(Request $request, Advertisement $advertisement): RedirectResponse
    {
        abort_unless($advertisement->status === 'approved'
            && $advertisement->starts_at->isPast()
            && $advertisement->ends_at->isFuture()
            && ($advertisement->billing_type === 'free'
                || ($advertisement->payment_status === 'paid' && $advertisement->spent_amount < $advertisement->total_budget)), 404);

        if (! filled($advertisement->target_url)) {
            return redirect()->route('advertisements.show', $advertisement);
        }

        AdvertisementEvent::record($advertisement, $request, 'click');
        return redirect()->away($advertisement->target_url);
    }

    /** Reklamverenin seçtiği yer. Yer değişmediyse yöneticinin ayrıntılı yayın alanı seçimleri korunur. */
    private function placement(?string $placement, ?Advertisement $current = null): array
    {
        if ($placement === null || ! \App\Support\SchemaFeatures::has('advertisements', 'show_in_reels')) return [];
        $reels = $placement === 'reels';
        if ($current && (bool) $current->show_in_reels === $reels) return [];
        if (! $current && ! $reels) return [];

        return ['show_in_reels' => $reels, 'show_in_feed' => ! $reels, 'show_in_sidebar_widget' => ! $reels]
            + ($reels ? ['show_above_header' => false, 'show_above_recommendations' => false, 'html_code' => null, 'video_url' => null] : []);
    }

    private function canEdit(User $user, Advertisement $advertisement): bool
    {
        return $user->is_admin || $user->is($advertisement->user);
    }
}
