<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Koleksiyon (dtf.ru/collectibles gibi): başarı rozetlerinin kataloğu ve üyelerin kazandıkları.
 *
 * İlk 15 rozet görselleriyle birlikte eklenir: ayın yazarları ve yorumcuları (her ay, sıraya göre), ardışık giriş
 * serileri ve sitedeki yıllar. Görseller resources/koleksiyon/ klasöründen public diskteki koleksiyon/ klasörüne
 * kopyalanır; panelde (Kullanıcı Yönetimi > Koleksiyon) değiştirilebilir. Arka planı şeffaf PNG'den 3D hali
 * profildeki rozetler gibi kendiliğinden oluşur.
 */
return new class extends Migration
{
    /** [anahtar, ad, kural, eşik, açıklama] */
    private const DEFAULTS = [
        ['ayin-yazari', 'Ayın yazarı', 'top_authors', 1, 'Yazıları ayın en çok tepkisini alan yazara verilir.'],
        ['ilk-10-yazar', 'İlk 10 yazar', 'top_authors', 10, 'Ayı, yazılarına en çok tepki alan ilk 10 yazar arasında bitirenlere verilir.'],
        ['ilk-20-yazar', 'İlk 20 yazar', 'top_authors', 20, 'Ayı, yazılarına en çok tepki alan ilk 20 yazar arasında bitirenlere verilir.'],
        ['ayin-yorumcusu', 'Ayın yorumcusu', 'top_commenters', 1, 'Yorumları ayın en çok tepkisini alan üyeye verilir.'],
        ['ilk-10-yorumcu', 'İlk 10 yorumcu', 'top_commenters', 10, 'Ayı, yorumlarına en çok tepki alan ilk 10 üye arasında bitirenlere verilir.'],
        ['ilk-20-yorumcu', 'İlk 20 yorumcu', 'top_commenters', 20, 'Ayı, yorumlarına en çok tepki alan ilk 20 üye arasında bitirenlere verilir.'],
        ['seri-365', '365 günlük seri', 'streak', 365, 'Ografi\'ye 365 gün üst üste girenlere verilir.'],
        ['seri-200', '200 günlük seri', 'streak', 200, 'Ografi\'ye 200 gün üst üste girenlere verilir.'],
        ['seri-100', '100 günlük seri', 'streak', 100, 'Ografi\'ye 100 gün üst üste girenlere verilir.'],
        ['seri-30', '30 günlük seri', 'streak', 30, 'Ografi\'ye 30 gün üst üste girenlere verilir.'],
        ['seri-10', '10 günlük seri', 'streak', 10, 'Ografi\'ye 10 gün üst üste girenlere verilir.'],
        ['seri-5', '5 günlük seri', 'streak', 5, 'Ografi\'ye 5 gün üst üste girenlere verilir.'],
        ['yil-10', '10 yıl', 'years', 10, 'Ografi\'de 10 yılını dolduran üyelere verilir.'],
        ['yil-5', '5 yıl', 'years', 5, 'Ografi\'de 5 yılını dolduran üyelere verilir.'],
        ['yil-1', '1 yıl', 'years', 1, 'Ografi\'de 1 yılını dolduran üyelere verilir.'],
    ];

    public function up(): void
    {
        Schema::create('collectibles', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('name', 80);
            $table->string('description', 250)->nullable();
            $table->string('image')->nullable();
            $table->string('rule', 30)->default('manual');
            $table->unsignedInteger('threshold')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('user_collectibles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('collectible_id')->constrained()->cascadeOnDelete();
            // Aylık rozetlerde ay (2026-11), diğerlerinde boş: aynı rozet bir üyeye her ay bir kez verilir.
            $table->string('period', 7)->default('');
            $table->unsignedSmallInteger('rank')->nullable();
            $table->timestamp('awarded_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'collectible_id', 'period']);
            $table->index(['collectible_id', 'period']);
        });

        $now = now();
        foreach (self::DEFAULTS as $order => [$key, $name, $rule, $threshold, $description]) {
            DB::table('collectibles')->insert([
                'key' => $key,
                'name' => $name,
                'description' => $description,
                'image' => $this->copyImage($key),
                'rule' => $rule,
                'threshold' => $threshold,
                'sort_order' => ($order + 1) * 10,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_collectibles');
        Schema::dropIfExists('collectibles');
    }

    private function copyImage(string $key): ?string
    {
        $source = resource_path('koleksiyon/'.$key.'.png');
        if (! is_file($source)) {
            return null;
        }

        $path = 'koleksiyon/'.$key.'.png';
        try {
            $disk = Storage::disk('public');
            if (! $disk->exists($path)) {
                $disk->put($path, (string) file_get_contents($source), 'public');
            }
        } catch (\Throwable) {
            return null;
        }

        return $path;
    }
};
