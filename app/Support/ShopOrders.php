<?php

namespace App\Support;

use App\Models\ShopOrder;
use App\Models\ShopSetting;
use App\Models\User;
use App\Services\UserNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Shop siparişleri: sepetten sipariş oluşturma, stok, durum değişiklikleri, alıcıya bildirim ve e-posta, yasal metinler.
 *
 * Ürünler ve stok shop_settings'in 1 numaralı satırındaki JSON listede durur. Sipariş verilirken bu satır işlem (transaction)
 * içinde kilitlenir, fiyat ve stok sunucuda bu listeden okunur (tarayıcıdan gelen fiyata hiç bakılmaz), sayı olarak girilmiş
 * stok düşülür; stok boşsa ("belirtilmemiş") sınır yoktur. İptal edilen siparişin stoku geri konur.
 */
final class ShopOrders
{
    public const MAX_QUANTITY = 20;

    public const PAYMENT_LABEL = 'Havale / EFT';

    public const LEGAL_FIELDS = ['seller_name', 'seller_address', 'seller_phone', 'seller_email', 'seller_mersis', 'pre_information', 'contract', 'kvkk_url', 'returns_url'];

    /** Tarayıcıdan gelen sepeti [slug => adet] biçimine getirir; tanınmayan ya da bozuk satırlar atılır. */
    public static function normalizeLines(mixed $input): array
    {
        $lines = [];
        foreach (is_array($input) ? $input : [] as $slug => $quantity) {
            if (! is_string($slug) || ! preg_match('/^[a-z0-9-]{1,120}$/D', $slug)) {
                continue;
            }
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
            if ($quantity === false || $quantity < 1) {
                continue;
            }
            $lines[$slug] = min(self::MAX_QUANTITY, $quantity);
        }

        return $lines;
    }

    /** Alıcının kayıtlı müşteri bilgileri sipariş için yeterli mi (ad, soyad, telefon, il, ilçe, mahalle, açık adres). */
    public static function profileIsComplete(User $user): bool
    {
        $p = is_array($user->shop_customer_profile) ? $user->shop_customer_profile : [];
        foreach (['first_name', 'last_name', 'phone', 'province', 'district', 'neighborhood', 'address'] as $key) {
            if (! filled($p[$key] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Siparişi oluşturur: fiyat ve stok kontrolü, stok düşümü, sipariş ve satırları, kabul edilen metinlerin kopyası.
     *
     * @param  array<string, int>  $lines  [slug => adet]
     *
     * @throws ValidationException
     */
    public static function place(User $user, array $lines, ?string $ip = null): ShopOrder
    {
        $lines = self::normalizeLines($lines);
        if ($lines === []) {
            throw ValidationException::withMessages(['items' => 'Sepetin boş.']);
        }
        if (! self::profileIsComplete($user)) {
            throw ValidationException::withMessages(['profile' => 'Sipariş için Shop profilimde ad, telefon ve teslimat adresini tamamla.']);
        }

        $order = DB::transaction(function () use ($user, $lines, $ip): ShopOrder {
            $row = DB::table('shop_settings')->where('id', 1)->lockForUpdate()->first();
            $products = $row ? (json_decode((string) $row->products, true) ?: []) : ShopSetting::defaults()['products'];
            $index = [];
            foreach ($products as $i => $product) {
                if (is_array($product) && isset($product['slug'])) {
                    $index[$product['slug']] = $i;
                }
            }

            $items = [];
            $subtotal = 0.0;
            $total = 0.0;
            $count = 0;
            foreach ($lines as $slug => $quantity) {
                $i = $index[$slug] ?? null;
                $product = $i === null ? null : $products[$i];
                if (! $product || ! ($product['enabled'] ?? false)) {
                    throw ValidationException::withMessages(['items' => 'Sepetindeki bir ürün artık satışta değil. Sepetini yenile.']);
                }
                $name = (string) ($product['name'] ?? $slug);
                $price = is_numeric($product['price'] ?? null) ? round((float) $product['price'], 2) : null;
                if ($price === null || $price <= 0) {
                    throw ValidationException::withMessages(['items' => $name.' için fiyat henüz belirlenmedi.']);
                }
                $stock = is_numeric($product['stock'] ?? null) && (float) $product['stock'] >= 0 ? (int) $product['stock'] : null;
                if ($stock !== null && $stock < $quantity) {
                    throw ValidationException::withMessages(['items' => $stock === 0
                        ? $name.' tükendi.'
                        : $name.' için stokta '.$stock.' adet var.']);
                }
                if ($stock !== null) {
                    $products[$i]['stock'] = $stock - $quantity;
                }
                $old = is_numeric($product['old_price'] ?? null) && (float) $product['old_price'] > $price ? round((float) $product['old_price'], 2) : null;
                $images = ShopSetting::productImagePaths($product);
                $items[] = [
                    'product_slug' => $slug,
                    'name' => $name,
                    'category' => $product['category'] ?? null,
                    'image' => $images[0] ?? null,
                    'unit_price' => $price,
                    'list_price' => $old,
                    'quantity' => $quantity,
                    'line_total' => round($price * $quantity, 2),
                ];
                $subtotal += ($old ?? $price) * $quantity;
                $total += $price * $quantity;
                $count += $quantity;
            }

            if ($row) {
                DB::table('shop_settings')->where('id', 1)->update([
                    'products' => json_encode(array_values($products), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
            }

            $p = $user->shop_customer_profile;
            $order = ShopOrder::query()->create([
                'user_id' => $user->id,
                'reference' => ShopOrder::newReference(),
                'status' => ShopOrder::STATUS_AWAITING_PAYMENT,
                'subtotal' => round($subtotal, 2),
                'discount' => round($subtotal - $total, 2),
                'total' => round($total, 2),
                'item_count' => $count,
                'customer_name' => trim($p['first_name'].' '.$p['last_name']),
                'customer_email' => $user->email,
                'customer_phone' => $p['phone'],
                'province' => $p['province'],
                'district' => $p['district'],
                'neighborhood' => $p['neighborhood'],
                'address' => $p['address'],
                'postal_code' => $p['postal_code'] ?? null,
                'legal_accepted_at' => now(),
                'legal_accepted_ip' => $ip,
            ]);
            $order->items()->createMany($items);
            $order->load('items');
            $order->forceFill([
                'pre_information' => self::renderLegal('pre_information', $order),
                'contract' => self::renderLegal('contract', $order),
            ])->save();

            return $order;
        });

        self::notify($order, 'Siparişin alındı', $order->reference.' kodlu siparişin alındı. Havale ya da EFT açıklamasına bu kodu yaz; ödemen görülünce siparişin hazırlanır.');
        self::mailPlaced($order);

        return $order;
    }

    public static function markPaid(ShopOrder $order): void
    {
        abort_unless($order->isAwaitingPayment(), 422, 'Bu sipariş ödeme beklemiyor.');
        $order->forceFill(['status' => ShopOrder::STATUS_PAID, 'paid_at' => now()])->save();
        self::notify($order, 'Ödemen onaylandı', $order->reference.' kodlu siparişin hazırlanıyor.');
    }

    public static function markShipped(ShopOrder $order): void
    {
        abort_unless($order->isPaid(), 422, 'Kargoya yalnız ödemesi alınmış sipariş verilebilir.');
        $order->forceFill(['status' => ShopOrder::STATUS_SHIPPED, 'shipped_at' => now()])->save();
        self::notify($order, 'Siparişin kargoya verildi', $order->reference.' kodlu siparişin yola çıktı.');
    }

    /** İptal eder ve stoku geri koyar (yalnız kargoya verilmemiş siparişler). */
    public static function cancel(ShopOrder $order, ?string $note = null): void
    {
        abort_unless($order->isAwaitingPayment() || $order->isPaid(), 422, 'Bu sipariş iptal edilemez.');
        DB::transaction(function () use ($order, $note): void {
            $row = DB::table('shop_settings')->where('id', 1)->lockForUpdate()->first();
            if ($row) {
                $products = json_decode((string) $row->products, true) ?: [];
                foreach ($order->items as $item) {
                    foreach ($products as $i => $product) {
                        if (($product['slug'] ?? null) === $item->product_slug && is_numeric($product['stock'] ?? null)) {
                            $products[$i]['stock'] = (int) $product['stock'] + $item->quantity;
                        }
                    }
                }
                DB::table('shop_settings')->where('id', 1)->update([
                    'products' => json_encode(array_values($products), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
            }
            $order->forceFill(['status' => ShopOrder::STATUS_CANCELLED, 'cancelled_at' => now(), 'admin_note' => $note ?: $order->admin_note])->save();
        });
        self::notify($order, 'Siparişin iptal edildi', $order->reference.' kodlu siparişin iptal edildi.'.($note ? ' '.$note : ''));
    }

    /** Ödeme bilgileri: Pro ile aynı banka hesabı (config/redesign.php, pro.bank). */
    public static function bank(): array
    {
        $bank = config('redesign.pro.bank', []);

        return [
            'name' => $bank['name'] ?? null,
            'type' => $bank['type'] ?? null,
            'bank' => $bank['bank'] ?? null,
            'iban' => $bank['iban'] ?? null,
            'ready' => filled($bank['iban'] ?? null) && filled($bank['name'] ?? null),
        ];
    }

    /** Satıcı bilgileri ve yasal metin şablonları (Shop yönetimi > Satış ve yasal metinler). */
    public static function legal(): array
    {
        $saved = [];
        if (Schema::hasColumn('shop_settings', 'legal')) {
            $saved = json_decode((string) DB::table('shop_settings')->where('id', 1)->value('legal'), true) ?: [];
        }

        return array_replace(self::legalDefaults(), array_filter(array_intersect_key($saved, array_flip(self::LEGAL_FIELDS)), 'filled'));
    }

    public static function legalDefaults(): array
    {
        return [
            'seller_name' => 'OgraFi',
            'seller_address' => '',
            'seller_phone' => '',
            'seller_email' => '',
            'seller_mersis' => '',
            'kvkk_url' => '',
            'returns_url' => '',
            'pre_information' => "ÖN BİLGİLENDİRME FORMU\n\n1. SATICI\nUnvan: {satici_unvan}\nAdres: {satici_adres}\nTelefon: {satici_telefon}\nE-posta: {satici_eposta}\nMERSİS / Vergi no: {satici_mersis}\n\n2. ALICI\nAd soyad: {alici}\nTelefon: {alici_telefon}\nE-posta: {alici_eposta}\nTeslimat adresi: {teslimat_adresi}\n\n3. SİPARİŞ\nSipariş kodu: {siparis_kodu}\nTarih: {tarih}\n{urunler}\nToplam (KDV dahil): {toplam}\nÖdeme: {odeme}\n\n4. CAYMA HAKKI, TESLİMAT VE ŞİKÂYETLER\n[Bu bölümün metnini Shop yönetimi > Satış ve yasal metinler'den yazın.]",
            'contract' => "MESAFELİ SATIŞ SÖZLEŞMESİ\n\nSATICI: {satici_unvan}, {satici_adres}\nALICI: {alici}, {teslimat_adresi}\n\nKONU\n{siparis_kodu} kodlu siparişteki ürünlerin satışı:\n{urunler}\nToplam (KDV dahil): {toplam}\nÖdeme: {odeme}\n\n[Sözleşmenin maddelerini Shop yönetimi > Satış ve yasal metinler'den yazın.]",
        ];
    }

    /**
     * Ödeme sayfası için kaydedilmemiş bir sipariş: sepetteki ürünlerin bugünkü fiyatı, stok ve alıcının bilgileriyle.
     * Ön bilgilendirme formu ve sözleşme, sipariş verilmeden önce bununla gösterilir. Satışta olmayan, fiyatı ya da stoku
     * yetmeyen satırlar 'problems' içinde döner.
     *
     * @return array{order: ShopOrder, problems: array<string, string>}
     */
    public static function preview(User $user, array $lines): array
    {
        $products = ShopSetting::productsForDisplay();
        $items = collect();
        $problems = [];
        $subtotal = 0.0;
        $total = 0.0;
        $count = 0;
        foreach (self::normalizeLines($lines) as $slug => $quantity) {
            $product = $products[$slug] ?? null;
            if (! $product) {
                $problems[$slug] = 'Bu ürün artık satışta değil.';

                continue;
            }
            $price = is_numeric($product['price'] ?? null) ? round((float) $product['price'], 2) : null;
            $stock = is_numeric($product['stock'] ?? null) && (float) $product['stock'] >= 0 ? (int) $product['stock'] : null;
            if ($price === null || $price <= 0) {
                $problems[$slug] = 'Fiyatı henüz belirlenmedi.';
            } elseif ($stock !== null && $stock < $quantity) {
                $problems[$slug] = $stock === 0 ? 'Tükendi.' : 'Stokta '.$stock.' adet var.';
            }
            $old = $price !== null && is_numeric($product['old_price'] ?? null) && (float) $product['old_price'] > $price ? round((float) $product['old_price'], 2) : null;
            $items->push(new \App\Models\ShopOrderItem([
                'product_slug' => $slug,
                'name' => (string) ($product['name'] ?? $slug),
                'category' => $product['category'] ?? null,
                'image' => $product['image'] ?? null,
                'unit_price' => $price ?? 0,
                'list_price' => $old,
                'quantity' => $quantity,
                'line_total' => round(($price ?? 0) * $quantity, 2),
            ]));
            if ($price !== null) {
                $subtotal += ($old ?? $price) * $quantity;
                $total += $price * $quantity;
            }
            $count += $quantity;
        }

        $p = is_array($user->shop_customer_profile) ? $user->shop_customer_profile : [];
        $order = new ShopOrder([
            'reference' => '—',
            'status' => ShopOrder::STATUS_AWAITING_PAYMENT,
            'subtotal' => round($subtotal, 2),
            'discount' => round($subtotal - $total, 2),
            'total' => round($total, 2),
            'item_count' => $count,
            'customer_name' => trim(($p['first_name'] ?? '').' '.($p['last_name'] ?? '')),
            'customer_email' => $user->email,
            'customer_phone' => (string) ($p['phone'] ?? ''),
            'province' => (string) ($p['province'] ?? ''),
            'district' => (string) ($p['district'] ?? ''),
            'neighborhood' => (string) ($p['neighborhood'] ?? ''),
            'address' => (string) ($p['address'] ?? ''),
            'postal_code' => $p['postal_code'] ?? null,
        ]);
        $order->setRelation('items', $items);

        return ['order' => $order, 'problems' => $problems];
    }

    /** Şablondaki {alanları} siparişin (ya da ödeme sayfasındaki önizlemenin) verisiyle doldurur. */
    public static function renderLegal(string $which, ShopOrder $order): string
    {
        $legal = self::legal();
        $lines = $order->items->map(fn ($item): string => '- '.$item->name.' × '.$item->quantity.': '.self::money((float) $item->line_total))->implode("\n");

        return strtr((string) ($legal[$which] ?? ''), [
            '{satici_unvan}' => $legal['seller_name'] ?: '—',
            '{satici_adres}' => $legal['seller_address'] ?: '—',
            '{satici_telefon}' => $legal['seller_phone'] ?: '—',
            '{satici_eposta}' => $legal['seller_email'] ?: '—',
            '{satici_mersis}' => $legal['seller_mersis'] ?: '—',
            '{alici}' => $order->customer_name,
            '{alici_telefon}' => $order->customer_phone,
            '{alici_eposta}' => (string) $order->customer_email,
            '{teslimat_adresi}' => $order->fullAddress(),
            '{siparis_kodu}' => $order->reference,
            '{tarih}' => ($order->created_at ?? now())->timezone('Europe/Istanbul')->format('d.m.Y H:i'),
            '{urunler}' => $lines,
            '{toplam}' => self::money((float) $order->total),
            '{odeme}' => self::PAYMENT_LABEL,
        ]);
    }

    public static function money(float $amount): string
    {
        return number_format($amount, 2, ',', '.').' ₺';
    }

    /** Alıcıya sitenin kendi bildirimi; gönderilemezse sipariş yine geçerlidir. */
    private static function notify(ShopOrder $order, string $title, string $body): void
    {
        if (! $order->user) {
            return;
        }
        try {
            UserNotificationService::send($order->user, 'announcements', $title, $body, route('shop.orders.show', $order->reference));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /** Sipariş özeti ve kabul edilen metinlerin kopyası e-postayla; e-posta gidemezse sipariş yine geçerlidir. */
    private static function mailPlaced(ShopOrder $order): void
    {
        if (! filled($order->customer_email)) {
            return;
        }
        try {
            Mail::to($order->customer_email)->send(new \App\Mail\ShopOrderPlaced($order));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
