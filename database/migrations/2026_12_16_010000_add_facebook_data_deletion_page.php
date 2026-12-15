<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Meta > Facebook Girişi > "Veri silme talimatları URL'si" için herkese açık sayfa: /page/facebook-veri-silme
 * Yönetim panelindeki site sayfalarından düzenlenebilir; yeniden çalıştırılırsa mevcut sayfaya dokunmaz.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('site_pages')->where('slug', 'facebook-veri-silme')->exists()) return;

        $content = <<<'HTML'
<p>OgraFi'ye "Facebook ile devam et" seçeneğiyle giriş yaptıysan, Facebook'tan yalnızca şu bilgileri alırız: Facebook kullanıcı kimliğin, adın, e-posta adresin ve profil fotoğrafının adresi. Bu bilgiler yalnızca hesabına giriş yapabilmen için kullanılır.</p>
<h2>Facebook bağlantısını ve Facebook'tan alınan verileri silmek</h2>
<p>Aşağıdaki yollardan herhangi birini kullanabilirsin:</p>
<ol>
<li><strong>OgraFi üzerinden:</strong> OgraFi'ye giriş yap, <a href="https://ografi.com/settings">Ayarlar</a> sayfasındaki <strong>Sosyal hesaplar</strong> bölümünde Facebook'un yanındaki seçenekle bağlantıyı kaldır. Facebook kimliğin, e-postan ve profil fotoğrafı adresin bağlantıyla birlikte silinir.</li>
<li><strong>Facebook üzerinden:</strong> Facebook'ta <strong>Ayarlar ve gizlilik &gt; Ayarlar &gt; Uygulamalar ve internet siteleri</strong> bölümüne git, <strong>OgraFi</strong>'yi bul ve <strong>Kaldır</strong>'a bas. Kaldırma işlemi bize otomatik bildirilir ve Facebook bağlantın ile Facebook'tan alınan bilgiler silinir. Aynı ekrandan veri silme isteği de gönderebilirsin; isteğin işlendiğinde sana bir onay kodu verilir.</li>
<li><strong>Hesabının tamamını silmek için:</strong> OgraFi'de <a href="https://ografi.com/settings">Ayarlar</a> sayfasındaki hesap silme bölümünü kullanabilirsin. Bu işlem OgraFi hesabını ve hesabına bağlı kişisel verileri siler.</li>
</ol>
<p>Yardıma ihtiyacın olursa <a href="https://ografi.com/contacts">iletişim sayfasından</a> bize yazabilirsin. Kişisel verilerin hakkında daha fazla bilgi için <a href="https://ografi.com/page/privacy-policy">Gizlilik Politikası</a>'nı inceleyebilirsin.</p>
HTML;

        $now = now();
        DB::table('site_pages')->insert([
            'title' => 'Facebook Verisi Silme Talimatları',
            'slug' => 'facebook-veri-silme',
            'content' => $content,
            'meta_title' => 'Facebook Verisi Silme Talimatları',
            'meta_description' => "OgraFi'de Facebook ile giriş bağlantını ve Facebook'tan alınan verileri nasıl silebileceğini anlatır.",
            'is_published' => true,
            'published_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('site_pages')->where('slug', 'facebook-veri-silme')->delete();
    }
};
