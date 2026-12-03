<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Yeni ayarlar bölümünün sunucu tarafı (yeni tasarım, config/redesign.php):
| - yorum izni: yazılarına kim yorum yapabilir (herkes, takipçiler, kimse)
| - akış: ana sayfanın varsayılan akışı, gizlenen kelimeler ve kanallar
| - görünüş: tema (açık, koyu, sistem) ve Pro için vurgu rengi
| - Pro abonelik: bitiş tarihi kullanıcıda, ödeme talepleri pro_subscriptions'ta (havale ile, yönetici onaylar)
| Var olan hiçbir sütun değişmez; hepsi boş ya da varsayılan değerle başlar.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('comment_policy', 16)->default('everyone');
            $table->string('feed_default', 16)->nullable();
            $table->json('muted_words')->nullable();
            $table->json('muted_channels')->nullable();
            $table->string('theme', 8)->nullable();
            $table->string('accent', 16)->nullable();
            $table->timestamp('pro_until')->nullable();
        });

        Schema::create('pro_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('plan', 16);
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('TRY');
            $table->string('method', 16)->default('havale');
            $table->string('status', 16)->default('pending');
            $table->string('reference', 32)->unique();
            $table->string('payer_name')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pro_subscriptions');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['comment_policy', 'feed_default', 'muted_words', 'muted_channels', 'theme', 'accent', 'pro_until']);
        });
    }
};
