<?php

namespace App\Http\Controllers;

use App\Models\ShopSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ShopCustomerProfileController extends Controller
{
    private function ready(): void
    {
        abort_unless(ShopSetting::isPublicEnabled(), 404);
        abort_unless(Schema::hasColumn('users', 'shop_customer_profile'), 503);
    }

    private function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $stored = $user->shop_customer_profile;
        return response()->json([
            'saved' => is_array($stored) && $stored !== [],
            'profile' => ['email' => $user->email] + (is_array($stored) ? $stored : []),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request): JsonResponse
    {
        $this->ready();
        return $this->profile($request);
    }

    public function update(Request $request): JsonResponse
    {
        $this->ready();
        $section = $request->validate(['section' => ['sometimes', 'required', 'in:general,delivery']])['section'] ?? null;
        $rules = [
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:25', 'regex:/^\+?[0-9 ()-]{7,25}$/', function ($attribute, $value, $fail): void {
                $digits = preg_replace('/\D/', '', $value);
                if (strlen($digits) < 7 || strlen($digits) > 15) $fail('Geçerli bir telefon numarası girin.');
            }],
            'province' => ['required', 'string', 'max:80'],
            'district' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:500'],
            'postal_code' => ['nullable', 'string', 'regex:/^[0-9]{5}$/D'],
        ];
        $fields = match ($section) {
            'general' => ['first_name', 'last_name', 'phone'],
            'delivery' => ['province', 'district', 'address', 'postal_code'],
            default => array_keys($rules),
        };
        $data = $request->validate(array_intersect_key($rules, array_flip($fields)), [
            'required' => ':attribute alanı zorunludur.',
            'phone.regex' => 'Geçerli bir telefon numarası girin.',
            'postal_code.regex' => 'Posta kodu 5 rakamdan oluşmalıdır.',
        ], [
            'first_name' => 'Ad', 'last_name' => 'Soyad', 'phone' => 'Telefon',
            'province' => 'İl', 'district' => 'İlçe', 'address' => 'Açık adres',
            'postal_code' => 'Posta kodu',
        ]);
        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $data): void {
            $user = \App\Models\User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $stored = $user->shop_customer_profile ?? [];
            $user->forceFill(['shop_customer_profile' => array_replace($stored, $data)])->save();
        });
        $request->user()->refresh();
        return $this->profile($request);
    }

    public function destroy(Request $request): JsonResponse
    {
        $this->ready();
        $request->user()->forceFill(['shop_customer_profile' => null])->save();
        return $this->profile($request);
    }
}
