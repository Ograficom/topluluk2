<?php

namespace App\Http\Controllers;

use App\Models\ShopOrder;
use App\Models\ShopSetting;
use App\Support\ShopOrders;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Shop'un alıcı tarafı: ödeme sayfası, sepet önizlemesi (fiyat, stok, yasal metinler sunucudan), sipariş verme, sipariş
 * sayfası ve Shop profilim sayfası. Sepet tarayıcıda durur ([slug => adet]); fiyat ve stok her zaman sunucuda denetlenir.
 */
class ShopOrderController extends Controller
{
    private function ready(): void
    {
        abort_unless(ShopSetting::isPublicEnabled(), 404);
    }

    public function checkout(): Response
    {
        $this->ready();
        $products = ShopSetting::productsForDisplay();

        return response()->view('pages.shop-odeme', [
            'products' => $products,
            'legal' => ShopOrders::legal(),
            'profileComplete' => auth()->check() && ShopOrders::profileIsComplete(auth()->user()),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request): JsonResponse
    {
        $this->ready();
        $data = $request->validate(['items' => ['present', 'array', 'max:50']]);
        ['order' => $order, 'problems' => $problems] = ShopOrders::preview($request->user(), $data['items']);

        return response()->json([
            'count' => $order->item_count,
            'subtotal' => ShopOrders::money((float) $order->subtotal),
            'discount' => (float) $order->discount > 0 ? '−'.ShopOrders::money((float) $order->discount) : null,
            'total' => ShopOrders::money((float) $order->total),
            'problems' => $problems,
            'profile_complete' => ShopOrders::profileIsComplete($request->user()),
            'pre_information' => ShopOrders::renderLegal('pre_information', $order),
            'contract' => ShopOrders::renderLegal('contract', $order),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $this->ready();
        $data = $request->validate([
            'items' => ['required', 'array', 'max:50'],
            'legal' => ['accepted'],
        ], [
            'items.required' => 'Sepetin boş.',
            'legal.accepted' => 'Siparişi vermek için ön bilgilendirme formunu ve mesafeli satış sözleşmesini onayla.',
        ]);
        $order = ShopOrders::place($request->user(), $data['items'], $request->ip());
        $url = route('shop.orders.show', $order->reference);
        $request->session()->put('shop_order_placed', $order->reference);

        return $request->expectsJson()
            ? response()->json(['reference' => $order->reference, 'url' => $url], 201)
            : redirect()->to($url);
    }

    public function show(Request $request, string $reference): Response
    {
        $this->ready();
        $order = ShopOrder::query()->with('items')
            ->where('reference', $reference)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return response()->view('pages.shop-siparis', [
            'order' => $order,
            'bank' => ShopOrders::bank(),
            'justPlaced' => $request->session()->pull('shop_order_placed') === $order->reference,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function profile(Request $request): Response
    {
        $this->ready();
        $tab = in_array($request->query('bolum'), ['siparisler', 'favoriler', 'bilgiler', 'teslimat', 'kurye', 'indirilebilir'], true)
            ? $request->query('bolum') : 'siparisler';
        $orders = ShopOrder::query()->with('items')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return response()->view('pages.shop-profil', [
            'tab' => $tab,
            'orders' => $orders,
            'bank' => ShopOrders::bank(),
            'awaiting' => ShopOrder::query()->where('user_id', $request->user()->id)->where('status', ShopOrder::STATUS_AWAITING_PAYMENT)->count(),
        ])->header('Cache-Control', 'private, no-store');
    }
}
