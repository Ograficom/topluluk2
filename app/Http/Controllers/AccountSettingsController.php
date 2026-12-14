<?php

namespace App\Http\Controllers;

use App\Models\ProSubscription;
use App\Support\CommentPolicy;
use App\Support\FeedFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Yeni ayarlar bölümünün yeni kayıtları (yeni tasarım, 2026-12-03): yorum izni, akış ve filtreler, görünüş, Pro talebi.
 * Profil, şifre, e-posta, iki adımlı giriş, bildirimler, engellenenler ve hesap silme SettingsController'da kalır.
 */
class AccountSettingsController extends Controller
{
    public function updateComments(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'comment_policy' => ['required', Rule::in(array_keys(CommentPolicy::OPTIONS))],
        ]);

        $request->user()->forceFill(['comment_policy' => $validated['comment_policy']])->save();

        return back()->with('status', 'Yorum ayarın kaydedildi.');
    }

    public function updateFeed(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'feed_default' => ['required', Rule::in(['latest', 'popular', 'following'])],
            'muted_words' => ['nullable', 'string', 'max:3000'],
            'muted_channels' => ['nullable', 'array', 'max:200'],
            'muted_channels.*' => ['integer', Rule::exists('channels', 'id')],
            'show_adult_content' => ['sometimes', 'boolean'],
        ]);

        $words = FeedFilters::parseWords($validated['muted_words'] ?? '');
        $channels = array_values(array_unique(array_map('intval', $validated['muted_channels'] ?? [])));

        $request->user()->forceFill([
            'feed_default' => $validated['feed_default'] === 'latest' ? null : $validated['feed_default'],
            'muted_words' => $words ?: null,
            'muted_channels' => $channels ?: null,
        ] + ($request->has('show_adult_content') ? ['show_adult_content' => $request->boolean('show_adult_content')] : []))->save();

        return back()->with('status', 'Akış ayarların kaydedildi.');
    }

    /** Tema herkes için; vurgu rengi (mavi dışında) Pro için. Üst menüdeki tema düğmesi de buraya JSON ile yazar. */
    public function updateAppearance(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'theme' => ['sometimes', Rule::in(['light', 'dark', 'system'])],
            'accent' => ['sometimes', 'nullable', 'string', function ($attribute, $value, $fail) {
                if (! in_array($value, array_keys(config('redesign.accents', [])), true) && ! preg_match('/\\A#[0-9a-fA-F]{6}\\z/', $value)) {
                    $fail('Geçerli bir renk seç.');
                }
            }],
            'avatar_frame' => ['sometimes', 'nullable', 'string', 'regex:/\A([a-z]{2,12}|#[0-9a-fA-F]{6}(#[0-9a-fA-F]{6})?)\z/'],
        ]);

        $accent = $validated['accent'] ?? null;
        if (array_key_exists('accent', $validated) && $accent !== null && $accent !== 'mavi' && ! $user->isPro()) {
            throw ValidationException::withMessages(['accent' => 'Özel renkler Pro aboneler içindir.']);
        }

        $changes = [];
        if (array_key_exists('theme', $validated)) {
            $changes['theme'] = $validated['theme'];
        }
        if (array_key_exists('accent', $validated)) {
            $changes['accent'] = $accent === 'mavi' ? null : $accent;
        }
        // PRO profil çerçevesi; göç çalışmadıysa ya da PRO değilse yok sayılır.
        if (array_key_exists('avatar_frame', $validated) && $user->isPro() && \App\Support\SchemaFeatures::has('users', 'avatar_frame')) {
            $frame = (string) ($validated['avatar_frame'] ?? '');
            if ($frame !== '' && ! str_starts_with($frame, '#') && ! in_array($frame, ['tema', 'kapali'], true) && ! isset(\App\Support\AvatarFrame::PRESETS[$frame])) {
                throw ValidationException::withMessages(['avatar_frame' => 'Geçerli bir çerçeve seç.']);
            }
            $changes['avatar_frame'] = in_array($frame, ['', \App\Support\AvatarFrame::DEFAULT], true) ? null : (str_starts_with($frame, '#') ? strtoupper($frame) : $frame);
        }
        $user->forceFill($changes)->save();

        if ($request->expectsJson()) {
            return response()->json(['theme' => $user->theme, 'accent' => $user->accent, 'avatar_frame' => $user->avatar_frame ?? null]);
        }

        return back()->with('status', 'Görünüş ayarın kaydedildi.');
    }

    /** Pro talebi: bekleyen talep varsa yalnız planı değişir, yoksa yeni bir ödeme kodu açılır. */
    public function subscribePro(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'plan' => ['required', Rule::in(array_keys(ProSubscription::PLANS))],
            'method' => ['nullable', Rule::in(['havale', 'google_pay_test'])],
            'payer_name' => ['nullable', 'string', 'max:120'],
        ]);
        if (($validated['method'] ?? 'havale') === 'google_pay_test') {
            return redirect()->route('pro.checkout.test', ['plan' => $validated['plan']]);
        }

        $amount = (float) config('redesign.pro.prices.'.$validated['plan'], 0);

        $pending = $user->proSubscriptions()->where('status', ProSubscription::STATUS_PENDING)->latest('id')->first();
        if ($pending) {
            $pending->forceFill([
                'plan' => $validated['plan'],
                'amount' => $amount,
                'payer_name' => $validated['payer_name'] ?? $pending->payer_name,
            ])->save();
        } else {
            $user->proSubscriptions()->create([
                'plan' => $validated['plan'],
                'amount' => $amount,
                'currency' => 'TRY',
                'method' => 'havale',
                'status' => ProSubscription::STATUS_PENDING,
                'reference' => ProSubscription::newReference(),
                'payer_name' => $validated['payer_name'] ?? null,
            ]);
            app(\App\Services\GoogleAnalyticsMeasurement::class)->record($request, 'pro_subscription_requested');
        }

        return redirect()->route('settings.section', 'pro')
            ->with('status', 'Ödeme bilgileri aşağıda. Havalenin açıklamasına ödeme kodunu yazman yeterli.');
    }

    public function cancelPro(Request $request, ProSubscription $subscription): RedirectResponse
    {
        abort_unless($subscription->user_id === $request->user()->id, 404);

        if (! $subscription->isPending()) {
            return back()->withErrors(['pro' => 'Bu talep artık iptal edilemez.']);
        }

        $subscription->forceFill(['status' => ProSubscription::STATUS_CANCELLED])->save();

        return back()->with('status', 'Pro talebin iptal edildi.');
    }
}
