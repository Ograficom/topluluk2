<?php

/*
| Yeni tasarımın ayarlar bölümü (2026-12-03). web.php'den sonra yüklenir (bootstrap/app.php, withRouting "then").
|
| /settings/{bölüm} sayfaları SettingsController@edit ile açılır: yeni tasarımda resources/views/redesign/settings/index
| bölümü adresten okur; eski tasarımda aynı adres eski ayarlar sayfasını gösterir. Yeni kayıtlar AccountSettingsController'da.
| İstek sınırlarına kendi önekleri verildi: Laravel'de öneksiz sınırlar oturum açmış kullanıcı için tek sayaç paylaşır.
*/

use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::view('/pro', 'pro.index')->name('pro.index');
Route::get('/pro/odeme/test', function (\Illuminate\Http\Request $request) {
    $plan = $request->query('plan', 'monthly');
    abort_unless(is_string($plan) && isset(\App\Models\ProSubscription::PLANS[$plan]), 404);
    if (\App\Models\WhatsAppOtpSetting::current()->requiredForPro() && ! $request->user()->hasVerifiedPhone()) {
        return redirect()->to(route('settings.section', 'pro').'#telefon')
            ->withErrors(['phone' => 'Pro için önce telefon numaranı WhatsApp koduyla doğrula.']);
    }
    $price = config('redesign.pro.prices.'.$plan);
    abort_unless(is_numeric($price) && is_finite((float) $price) && (float) $price > 0, 503);
    $proPlan = $plan;
    $products = ['pro-'.$plan => [
        'name' => 'OgraFi PRO – '.\App\Models\ProSubscription::PLANS[$plan],
        'price' => $price,
        'icon' => 'badge-check',
    ]];

    return response()->view('pages.shop-checkout', compact('products', 'proPlan'))
        ->header('Cache-Control', 'private, no-store');
})->middleware('auth')->name('pro.checkout.test');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/settings/{section}', [SettingsController::class, 'edit'])
        ->where('section', 'blog|akis|engellenenler|genel|tasarim|bildirimler|pro')
        ->name('settings.section');

    Route::post('/settings/app-icon', function (\Illuminate\Http\Request $request) {
        $data = $request->validate(['icon' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Support\PersonalAppIcon::OPTIONS))]]);
        abort_unless($data['icon'] === 'classic' || $request->user()->isPro(), 403);
        return back()->with('status', 'Uygulama simgesi tercihin kaydedildi.')->withCookie(cookie('ografi_app_icon', $data['icon'], 525600));
    })->name('settings.app-icon');
    Route::patch('/settings/comments', [AccountSettingsController::class, 'updateComments'])->name('settings.comments.update');
    Route::patch('/settings/feed', [AccountSettingsController::class, 'updateFeed'])->name('settings.feed.update');
    Route::patch('/settings/appearance', [AccountSettingsController::class, 'updateAppearance'])
        ->middleware('throttle:60,1,gorunus')->name('settings.appearance.update');
    Route::post('/settings/pro', [AccountSettingsController::class, 'subscribePro'])
        ->middleware('throttle:10,1,pro-talep')->name('settings.pro.subscribe');
    Route::delete('/settings/pro/{subscription}', [AccountSettingsController::class, 'cancelPro'])
        ->whereNumber('subscription')->name('settings.pro.cancel');

    // Telefonu WhatsApp koduyla doğrulama (Pro talebi için gerekebilir); panelde kapalıyken 404.
    Route::post('/settings/telefon/kod', [\App\Http\Controllers\WhatsAppOtpController::class, 'sendVerifyCode'])
        ->middleware('throttle:5,10,telefon-kod')->name('settings.phone.send');
    Route::post('/settings/telefon/dogrula', [\App\Http\Controllers\WhatsAppOtpController::class, 'verifyPhone'])
        ->middleware('throttle:10,10,telefon-dogrula')->name('settings.phone.verify');
    Route::delete('/settings/telefon/kod', [\App\Http\Controllers\WhatsAppOtpController::class, 'cancelVerify'])
        ->name('settings.phone.cancel');
});

// Sol sütundaki QR kod ve mağaza düğmeleri: telefonun mağazasına yönlendirir (config/redesign.php, "app").
Route::get('/uygulama', function (\Illuminate\Http\Request $request) {
    $ios = (bool) preg_match('/iPhone|iPad|iPod/i', (string) $request->userAgent());

    return redirect()->away(config('redesign.app.'.($ios ? 'ios' : 'android')));
})->name('redesign.app');
