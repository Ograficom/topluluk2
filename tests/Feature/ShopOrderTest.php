<?php

namespace Tests\Feature;

use App\Filament\Pages\ShopManagement;
use App\Mail\ShopOrderPlaced;
use App\Models\ShopOrder;
use App\Models\User;
use App\Support\ShopOrders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** Shop siparişleri: sunucuda fiyat ve stok, yasal onay, alıcı sayfaları, yönetici durumları ve stokun korunması. */
class ShopOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['redesign.enabled' => true, 'redesign.pro.bank' => ['name' => 'Ografi', 'bank' => 'Banka', 'iban' => 'TR00 0000 0000 0000 0000 0000 00']]);
        DB::table('shop_settings')->insert([
            'id' => 1,
            'products' => json_encode([
                ['slug' => 'kazak', 'name' => 'Motifli kazak', 'category' => 'giyim', 'icon' => 'shopping-bag', 'enabled' => true, 'price' => 1500, 'old_price' => null, 'stock' => 3, 'description' => 'Kazak'],
                ['slug' => 'kulaklik', 'name' => 'Kablosuz kulaklık', 'category' => 'teknoloji', 'icon' => 'headphones', 'enabled' => true, 'price' => 1249.90, 'old_price' => 1499.90, 'stock' => null, 'description' => 'Kulaklık'],
                ['slug' => 'fiyatsiz', 'name' => 'Fiyatsız ürün', 'category' => 'aksesuar', 'icon' => 'gift', 'enabled' => true, 'price' => null, 'stock' => 5, 'description' => 'Yok'],
                ['slug' => 'gizli', 'name' => 'Gizli ürün', 'category' => 'aksesuar', 'icon' => 'gift', 'enabled' => false, 'price' => 10, 'stock' => 5, 'description' => 'Yok'],
            ]),
            'slides' => json_encode([]),
            'public_enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buyer(bool $complete = true): User
    {
        $user = User::factory()->create();
        if ($complete) {
            $user->forceFill(['shop_customer_profile' => [
                'first_name' => 'Ayşe', 'last_name' => 'Yılmaz', 'phone' => '0555 123 45 67',
                'province_id' => 34, 'district_id' => 1, 'neighborhood_id' => 1,
                'province' => 'İstanbul', 'district' => 'Kadıköy', 'neighborhood' => 'Caferağa',
                'address' => 'Moda Cad. No: 12 Daire: 4', 'postal_code' => '34710',
            ]])->save();
        }

        return $user->refresh();
    }

    private function stock(string $slug): mixed
    {
        $products = json_decode(DB::table('shop_settings')->where('id', 1)->value('products'), true);

        return collect($products)->firstWhere('slug', $slug)['stock'] ?? null;
    }

    public function test_order_uses_server_prices_lowers_stock_notifies_and_mails(): void
    {
        Mail::fake();
        $user = $this->buyer();

        $response = $this->actingAs($user)->postJson(route('shop.orders.store'), [
            'items' => ['kazak' => 2, 'kulaklik' => 1],
            'prices' => ['kazak' => 1, 'kulaklik' => 1],
            'legal' => '1',
        ])->assertCreated();

        $order = ShopOrder::query()->sole();
        $response->assertJson(['reference' => $order->reference, 'url' => route('shop.orders.show', $order->reference)]);
        $this->assertMatchesRegularExpression('/^SHP-[A-Z0-9]{6}$/', $order->reference);
        $this->assertSame(ShopOrder::STATUS_AWAITING_PAYMENT, $order->status);
        $this->assertSame('4249.90', (string) $order->total);
        $this->assertSame('4499.90', (string) $order->subtotal);
        $this->assertSame('250.00', (string) $order->discount);
        $this->assertSame(3, $order->item_count);
        $this->assertSame('Ayşe Yılmaz', $order->customer_name);
        $this->assertSame(2, $order->items()->count());
        $this->assertSame(1, $this->stock('kazak'));
        $this->assertNull($this->stock('kulaklik'));
        $this->assertStringContainsString($order->reference, $order->pre_information);
        $this->assertStringContainsString('Motifli kazak × 2', $order->contract);
        $this->assertNotNull($order->legal_accepted_at);
        $this->assertSame(1, $user->notifications()->count());
        Mail::assertSent(ShopOrderPlaced::class, fn (ShopOrderPlaced $mail): bool => $mail->hasTo($user->email) && $mail->order->is($order));
    }

    public function test_short_stock_unpriced_hidden_and_empty_carts_are_refused_and_nothing_changes(): void
    {
        $user = $this->buyer();
        $this->actingAs($user)->postJson(route('shop.orders.store'), ['items' => ['kazak' => 4], 'legal' => '1'])
            ->assertStatus(422)->assertJsonValidationErrors(['items' => 'stokta 3 adet']);
        $this->actingAs($user)->postJson(route('shop.orders.store'), ['items' => ['fiyatsiz' => 1], 'legal' => '1'])
            ->assertStatus(422)->assertJsonValidationErrors(['items' => 'fiyat henüz belirlenmedi']);
        $this->actingAs($user)->postJson(route('shop.orders.store'), ['items' => ['gizli' => 1], 'legal' => '1'])
            ->assertStatus(422)->assertJsonValidationErrors(['items' => 'artık satışta değil']);
        $this->actingAs($user)->postJson(route('shop.orders.store'), ['items' => ['yok' => 0], 'legal' => '1'])
            ->assertStatus(422);
        $this->assertSame(0, ShopOrder::query()->count());
        $this->assertSame(3, $this->stock('kazak'));
    }

    public function test_legal_approval_complete_profile_and_login_are_required(): void
    {
        $this->postJson(route('shop.orders.store'), ['items' => ['kazak' => 1], 'legal' => '1'])->assertUnauthorized();
        $this->actingAs($this->buyer())->postJson(route('shop.orders.store'), ['items' => ['kazak' => 1]])
            ->assertStatus(422)->assertJsonValidationErrors('legal');
        $this->actingAs($this->buyer(false))->postJson(route('shop.orders.store'), ['items' => ['kazak' => 1], 'legal' => '1'])
            ->assertStatus(422)->assertJsonValidationErrors('profile');
        $this->assertSame(0, ShopOrder::query()->count());
    }

    public function test_buyer_sees_only_own_orders(): void
    {
        $owner = $this->buyer();
        $order = ShopOrders::place($owner, ['kazak' => 1]);
        $this->get(route('shop.orders.show', $order->reference))->assertRedirect();
        $this->actingAs($owner)->get(route('shop.orders.show', $order->reference))->assertOk()->assertSee($order->reference);
        $this->actingAs($this->buyer())->get(route('shop.orders.show', $order->reference))->assertNotFound();
    }

    public function test_status_changes_notify_and_cancel_puts_stock_back(): void
    {
        $user = $this->buyer();
        $order = ShopOrders::place($user, ['kazak' => 2]);
        $this->assertSame(1, $this->stock('kazak'));

        ShopOrders::markPaid($order);
        $this->assertSame(ShopOrder::STATUS_PAID, $order->refresh()->status);
        $this->assertNotNull($order->paid_at);
        ShopOrders::markShipped($order);
        $this->assertSame(ShopOrder::STATUS_SHIPPED, $order->refresh()->status);
        $this->assertSame(3, $user->notifications()->count());

        $second = ShopOrders::place($user, ['kazak' => 1]);
        $this->assertSame(0, $this->stock('kazak'));
        ShopOrders::cancel($second, 'Ödeme gelmedi.');
        $this->assertSame(ShopOrder::STATUS_CANCELLED, $second->refresh()->status);
        $this->assertSame(1, $this->stock('kazak'));
        $this->assertSame('Ödeme gelmedi.', $second->admin_note);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        ShopOrders::cancel($order);
    }

    public function test_preview_returns_totals_problems_and_filled_texts(): void
    {
        $user = $this->buyer();
        $this->actingAs($user)->postJson(route('shop.orders.preview'), ['items' => ['kazak' => 5, 'kulaklik' => 1, 'fiyatsiz' => 1]])
            ->assertOk()
            ->assertJsonPath('problems.kazak', 'Stokta 3 adet var.')
            ->assertJsonPath('problems.fiyatsiz', 'Fiyatı henüz belirlenmedi.')
            ->assertJsonPath('profile_complete', true)
            ->assertJsonPath('total', '8.749,90 ₺')
            ->assertJson(fn ($json) => $json->where('pre_information', fn ($text) => str_contains($text, 'Ayşe Yılmaz') && str_contains($text, 'Kablosuz kulaklık × 1'))->etc());
    }

    public function test_shop_pages_render_search_product_checkout_and_profile_tabs(): void
    {
        $this->get(route('shop', ['q' => 'KAZAK']))->assertOk()
            ->assertSee('Motifli kazak')->assertDontSee('Kablosuz kulaklık – favori', false)->assertSee('1 ürün bulundu');
        $this->get(route('shop.product', ['slug' => 'kulaklik']))->assertOk()
            ->assertSee('KDV dahil')->assertSee('%17 indirim')->assertSee('data-adet-secici', false);
        $this->get(route('shop.product', ['slug' => 'fiyatsiz']))->assertOk()->assertSee('Fiyat belirlenmedi');

        $user = $this->buyer();
        $this->actingAs($user)->get(route('shop.checkout'))->assertOk()
            ->assertSee('Caferağa, Kadıköy / İstanbul')->assertSee('Siparişi oluştur')->assertSee('Ön bilgilendirme formunu');
        $order = ShopOrders::place($user, ['kulaklik' => 1]);
        $this->actingAs($user)->get(route('shop.profile'))->assertOk()->assertSee($order->reference)->assertSee('Ödeme bekliyor');
        $this->actingAs($user)->get(route('shop.profile', ['bolum' => 'bilgiler']))->assertOk()->assertSee('data-shop-customer', false);
        $this->actingAs($user)->get(route('shop.profile', ['bolum' => 'teslimat']))->assertOk()->assertSee('data-location-picker', false);
        $this->actingAs($this->buyer(false))->get(route('shop.checkout'))->assertOk()->assertSee('Teslimat bilgilerin eksik');
    }

    public function test_admin_order_list_is_for_admins_only(): void
    {
        $order = ShopOrders::place($this->buyer(), ['kulaklik' => 1]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/shop-orders')->assertOk()->assertSee($order->reference);
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get('/admin/shop-orders')->assertForbidden();
    }

    public function test_admin_save_keeps_stock_that_orders_lowered_and_saves_legal_texts(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        $page = Livewire::test(ShopManagement::class);

        ShopOrders::place($this->buyer(), ['kazak' => 2]);
        $this->assertSame(1, $this->stock('kazak'));

        $page->set('data.legal.seller_name', 'Ografi Bilişim')->call('save')->assertHasNoErrors();
        $this->assertSame(1, $this->stock('kazak'));
        $this->assertSame('Ografi Bilişim', ShopOrders::legal()['seller_name']);

        // The admin's own change to the stock still wins.
        $products = $page->get('data.products');
        $key = collect($products)->search(fn ($p) => ($p['slug'] ?? null) === 'kazak');
        $page->set("data.products.$key.stock", 9)->call('save')->assertHasNoErrors();
        $this->assertSame(9, (int) $this->stock('kazak'));
    }
}
