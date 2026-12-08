<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shop siparişleri: havale/EFT ile ödeme (Pro gibi ödeme kodu), durumlar ve satıcı ile yasal metinler.
 * Ürünler ve stok shop_settings'teki ürün listesinde kalır; sipariş satırı ürünün o anki adını ve fiyatını saklar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 20)->unique();
            $table->string('status', 24)->default('awaiting_payment')->index();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->unsignedInteger('item_count');
            $table->string('customer_name', 170);
            $table->string('customer_email')->nullable();
            $table->string('customer_phone', 32);
            $table->string('province', 80);
            $table->string('district', 80);
            $table->string('neighborhood', 120);
            $table->string('address', 500);
            $table->string('postal_code', 5)->nullable();
            $table->longText('pre_information')->nullable();
            $table->longText('contract')->nullable();
            $table->timestamp('legal_accepted_at')->nullable();
            $table->string('legal_accepted_ip', 45)->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('shop_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_order_id')->constrained()->cascadeOnDelete();
            $table->string('product_slug', 120);
            $table->string('name');
            $table->string('category', 60)->nullable();
            $table->string('image')->nullable();
            $table->decimal('unit_price', 12, 2);
            $table->decimal('list_price', 12, 2)->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });

        if (Schema::hasTable('shop_settings') && ! Schema::hasColumn('shop_settings', 'legal')) {
            Schema::table('shop_settings', function (Blueprint $table): void {
                $table->json('legal')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_order_items');
        Schema::dropIfExists('shop_orders');
        if (Schema::hasTable('shop_settings') && Schema::hasColumn('shop_settings', 'legal')) {
            Schema::table('shop_settings', function (Blueprint $table): void {
                $table->dropColumn('legal');
            });
        }
    }
};
