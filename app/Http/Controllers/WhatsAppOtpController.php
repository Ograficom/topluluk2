<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WhatsAppOtpSetting;
use App\Services\WhatsApp\WhatsAppOtp;
use App\Services\WhatsApp\WhatsAppOtpException;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * WhatsApp (NetGSM, 0850) ile tek kullanımlık kod akışları:
 *  - Şifremi unuttum: doğrulanmış telefona kod gider, kod + yeni şifre ile sıfırlanır.
 *  - Telefon doğrulama: Ayarlar > Pro'da numara eklenir/değiştirilir; Pro talebi için gerekebilir.
 * Panelde WhatsApp OTP kapalıyken bu adresler 404 döner, e-posta akışı aynen çalışır.
 */
class WhatsAppOtpController extends Controller
{
    private const SESSION_RESET_PHONE = 'wa_otp.reset_phone';
    private const SESSION_VERIFY_PHONE = 'wa_otp.verify_phone';

    public function __construct(private readonly WhatsAppOtp $otp)
    {
    }

    // ---- Şifremi unuttum ----

    public function resetRequestForm(): View
    {
        abort_unless(WhatsAppOtpSetting::current()->passwordResetAvailable(), 404);

        return view('auth.whatsapp-forgot-password');
    }

    public function sendResetCode(Request $request): RedirectResponse
    {
        abort_unless(WhatsAppOtpSetting::current()->passwordResetAvailable(), 404);

        $request->validate(['phone' => ['required', 'string', 'max:25']]);
        $phone = WhatsAppOtp::normalizePhone($request->input('phone'));

        if ($phone === null) {
            return back()->withInput()->withErrors(['phone' => 'Geçerli bir cep telefonu numarası yaz (ör. 0532 123 45 67).']);
        }

        // Numaranın kayıtlı olup olmadığı belli edilmez: kayıtlı değilse kod gönderilmez ama aynı yanıt döner.
        $user = User::query()->where('phone', $phone)->whereNotNull('phone_verified_at')->first();

        if ($user) {
            try {
                $this->otp->send(WhatsAppOtp::PURPOSE_PASSWORD_RESET, $phone, ['user_id' => $user->id]);
            } catch (WhatsAppOtpException $exception) {
                return back()->withInput()->withErrors(['phone' => $exception->getMessage()]);
            }
        }

        $request->session()->put(self::SESSION_RESET_PHONE, $phone);

        return redirect()->route('password.whatsapp.code')
            ->with('status', 'Numara bir hesaba bağlıysa WhatsApp ile 6 haneli kod gönderdik.');
    }

    public function resetCodeForm(Request $request): View|RedirectResponse
    {
        abort_unless(WhatsAppOtpSetting::current()->passwordResetAvailable(), 404);

        $phone = $request->session()->get(self::SESSION_RESET_PHONE);
        if (! is_string($phone)) {
            return redirect()->route('password.whatsapp.request');
        }

        return view('auth.whatsapp-reset-password', ['maskedPhone' => WhatsAppOtp::maskPhone($phone)]);
    }

    public function resetWithCode(Request $request): RedirectResponse
    {
        abort_unless(WhatsAppOtpSetting::current()->passwordResetAvailable(), 404);

        $phone = $request->session()->get(self::SESSION_RESET_PHONE);
        if (! is_string($phone)) {
            return redirect()->route('password.whatsapp.request');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:12'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);

        try {
            $context = $this->otp->verify(WhatsAppOtp::PURPOSE_PASSWORD_RESET, $phone, $validated['code']);
        } catch (WhatsAppOtpException $exception) {
            return back()->withErrors(['code' => $exception->getMessage()]);
        }

        $user = User::query()->whereKey($context['user_id'] ?? 0)->where('phone', $phone)->first();
        if (! $user) {
            return back()->withErrors(['code' => 'Kodun süresi dolmuş. Yeni kod iste.']);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        event(new PasswordReset($user));
        $request->session()->forget(self::SESSION_RESET_PHONE);

        return redirect()->route('login')->with('status', 'Şifren güncellendi. Yeni şifrenle giriş yapabilirsin.');
    }

    // ---- Telefon doğrulama (Ayarlar > Pro) ----

    public function sendVerifyCode(Request $request): RedirectResponse
    {
        abort_unless(WhatsAppOtpSetting::current()->isActive(), 404);

        $request->validate(['phone' => ['required', 'string', 'max:25']]);
        $phone = WhatsAppOtp::normalizePhone($request->input('phone'));
        $user = $request->user();

        if ($phone === null) {
            return $this->backToPro()->withInput()->withErrors(['phone' => 'Geçerli bir cep telefonu numarası yaz (ör. 0532 123 45 67).']);
        }
        if (User::query()->where('phone', $phone)->whereKeyNot($user->id)->exists()) {
            return $this->backToPro()->withInput()->withErrors(['phone' => 'Bu numara başka bir hesaba bağlı.']);
        }

        try {
            $this->otp->send(WhatsAppOtp::PURPOSE_PHONE_VERIFY, $phone, ['user_id' => $user->id]);
        } catch (WhatsAppOtpException $exception) {
            return $this->backToPro()->withInput()->withErrors(['phone' => $exception->getMessage()]);
        }

        $request->session()->put(self::SESSION_VERIFY_PHONE, $phone);

        return $this->backToPro()->with('status', WhatsAppOtp::maskPhone($phone).' numarasına WhatsApp ile kod gönderdik.');
    }

    public function verifyPhone(Request $request): RedirectResponse
    {
        abort_unless(WhatsAppOtpSetting::current()->isActive(), 404);

        $phone = $request->session()->get(self::SESSION_VERIFY_PHONE);
        if (! is_string($phone)) {
            return $this->backToPro()->withErrors(['code' => 'Önce numarana kod iste.']);
        }

        $validated = $request->validate(['code' => ['required', 'string', 'max:12']]);
        $user = $request->user();

        try {
            $context = $this->otp->verify(WhatsAppOtp::PURPOSE_PHONE_VERIFY, $phone, $validated['code']);
        } catch (WhatsAppOtpException $exception) {
            return $this->backToPro()->withErrors(['code' => $exception->getMessage()]);
        }

        if (($context['user_id'] ?? null) !== $user->id) {
            return $this->backToPro()->withErrors(['code' => 'Kodun süresi dolmuş. Yeni kod iste.']);
        }
        if (User::query()->where('phone', $phone)->whereKeyNot($user->id)->exists()) {
            return $this->backToPro()->withErrors(['phone' => 'Bu numara başka bir hesaba bağlı.']);
        }

        $user->forceFill(['phone' => $phone, 'phone_verified_at' => now()])->save();
        $request->session()->forget(self::SESSION_VERIFY_PHONE);

        return $this->backToPro()->with('status', 'Telefon numaran doğrulandı.');
    }

    public function cancelVerify(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_VERIFY_PHONE);

        return $this->backToPro();
    }

    private function backToPro(): RedirectResponse
    {
        return redirect()->to(route('settings.section', 'pro').'#telefon');
    }
}
