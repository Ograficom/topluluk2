<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $page = DB::table('site_pages')->where('slug', 'advertising-policy')->lockForUpdate()->first();

            if (! $page || ! filled($page->content)) {
                return;
            }

            $content = (string) $page->content;

            if (str_contains($content, 'Google AdSense yayıncı kuralları ve güvenli reklam gösterimi')) {
                return;
            }

            $content = str_replace(
                'OgraFi, ilerleyen dönemlerde Google AdSense veya benzeri reklam sağlayıcılarıyla çalışabilir.',
                'OgraFi, reklam hizmetleri kapsamında Google AdSense ve diğer üçüncü taraf reklam sağlayıcılarından yararlanabilir. Google reklamları etkinleştirildiğinde ilgili Google yayıncı politikaları uygulanır.',
                $content
            );

            $disclosures = <<<'HTML'
<h3>9.1. Google AdSense yayıncı kuralları ve güvenli reklam gösterimi</h3>
<p>Google AdSense reklamları etkinleştirildiğinde OgraFi, <a href="https://support.google.com/publisherpolicies/answer/48182?hl=tr">AdSense Program Politikaları</a>, <a href="https://support.google.com/publisherpolicies/answer/10502938?hl=tr">Google Yayıncı Politikaları</a> ve <a href="https://support.google.com/publisherpolicies/answer/10437795?hl=tr">Google Yayıncı Kısıtlamaları</a> kapsamında hareket eder. OgraFi'nin doğrudan sattığı reklamlar ve sponsorlu içerikler ile Google tarafından sunulan reklamlar birbirinden farklı reklam modelleridir; her biri ilgili mevzuata ve uygulanabilir hizmet şartlarına tabidir.</p>
<h3>9.2. Geçersiz trafik ve reklam etkileşimleri</h3>
<p>Reklam gösterimleri ve tıklamalar gerçek kullanıcı ilgisine dayanmalıdır. OgraFi yöneticilerinin ve reklam verenlerin kendi Google reklamlarına tıklaması, botlar veya otomatik araçlarla reklam gösterimi ve tıklama üretilmesi, tekrarlanan yapay etkileşimler, tıklama değişim sistemleri, ücretli tıklama trafiği ve kullanıcıları reklam tıklamaya teşvik etmek yasaktır. Reklama tıklama veya reklam görüntüleme karşılığında puan, ödül, indirim veya başka bir menfaat sunulamaz. Test ve geliştirme işlemleri gerçek reklam gösterimlerini veya tıklamalarını yapay biçimde artırmamalıdır.</p>
<p>Şüpheli trafik tespit edildiğinde ilgili reklam gösterimleri sınırlandırılabilir veya durdurulabilir; gerekli incelemeler yapılabilir ve Google'ın geçersiz trafik bildirim kanalları kullanılabilir. Reklam ölçümlerinin doğruluğu ve reklam verenlerin korunması esastır.</p>
<h3>9.3. Reklam yerleşimi ve etiketleme</h3>
<p>Google reklamları organik içeriklerden, kullanıcı gönderilerinden ve gezinme öğelerinden açıkça ayırt edilebilir olmalıdır. Etiket kullanıldığında Google reklamları için yalnızca Reklamlar veya Sponsorlu Bağlantılar gibi Google'ın izin verdiği karşılıklar kullanılır. OgraFi'nin doğrudan sponsorlu gönderilerinde mevcut sponsorluk açıklamaları geçerlidir. Reklamlar menü, indirme bağlantısı, oynatma düğmesi, sistem bildirimi veya başka bir işlev gibi gösterilemez.</p>
<p>Reklamlar kullanıcıları yanlışlıkla tıklamaya yönlendirecek şekilde etkileşim düğmelerine bitişik yerleştirilemez; yanıltıcı oklar, dikkat çekici yönlendirmeler veya içerik üzerinde engelleyici katmanlar kullanılamaz. Google reklamlarının koduna veya tıklama davranışına izinsiz müdahale edilemez. Reklam ve diğer ücretli tanıtımların miktarı, yayıncının asıl içeriğini aşamaz. İçeriği bulunmayan, düşük değerli, yalnızca gezinme veya hata ve yükleme amaçlı ekranlarda Google reklamlarına yer verilmez. Google reklamları özel mesaj ve diğer özel iletişimlerin ana içerik olduğu ekranlarda gösterilmez.</p>
<p>Yerleşim ayrıntıları için <a href="https://support.google.com/adsense/answer/1346295?hl=tr">Google reklam yerleşimi politikaları</a> geçerlidir.</p>
<h3>9.4. Kullanıcı içerikleri ve reklam uygunluğu</h3>
<p>OgraFi, kullanıcıların oluşturduğu gönderi, yorum, profil ve diğer herkese açık içerikleri de reklam uygunluğu açısından değerlendirmelidir. Yasa dışı faaliyetleri teşvik eden, fikrî hakları ihlal eden, çocukların cinsel istismarını içeren, açık cinsel nitelikli, nefret veya tehlikeli şiddet teşviki içeren ya da Google Yayıncı Politikalarını başka biçimde ihlal eden içeriklerle birlikte Google reklamı gösterilemez. Yetişkinlere yönelik veya başka şekilde Google Yayıncı Kısıtlamaları kapsamına giren içeriklerde reklam sunumu kısıtlanır ya da devre dışı bırakılır. İçeriğin yaş uyarısıyla veya bulanıklaştırılarak gösterilmesi tek başına reklam uygunluğu sağlamaz.</p>
<p>Uygunsuzluk şüphesi bulunan içeriklerde reklam yayını durdurulabilir; içerik incelemesi, kullanıcı bildirimi ve moderasyon süreçleri uygulanabilir. Google reklamlarının gösterildiği sayfalardaki kullanıcı içeriklerinin uygunluğundan yayıncı sorumludur.</p>
<h3>9.5. Gizlilik, çocuk güvenliği ve reklam tercihleri</h3>
<p>Google ve diğer üçüncü taraf reklam sağlayıcıları, reklam hizmetleri etkin olduğunda çerezler, web işaretçileri, IP adresleri ve diğer çevrim içi tanımlayıcıları kullanarak reklam sunumu ve ölçümü yapabilir. Kişiselleştirilmiş reklamlar önceki site ziyaretlerine dayanabilir. Ayrıntılar <a href="https://ografi.com/page/privacy-policy">OgraFi Gizlilik Politikası</a> ve <a href="https://policies.google.com/technologies/partner-sites?hl=tr">Google'ın iş ortağı sitelerinde veri kullanımı açıklaması</a> içinde yer alır.</p>
<p>Google reklam kişiselleştirmesi <a href="https://myadcenter.google.com/?hl=tr">Google Reklam Merkezim</a> üzerinden yönetilebilir. OgraFi'nin çerez tercihleri ve uygulanabilir reklam rıza arayüzü üzerinden izinler yönetilebilir veya geri çekilebilir. Avrupa Ekonomik Alanı, Birleşik Krallık ve İsviçre'de reklam sunumu için Google'ın kullanıcı rızası ve sertifikalı rıza yönetim platformu gerekliliklerine uyulması gerekir.</p>
<p>Reklam hedefleme amacıyla hassas kişisel veri kategorileri veya Google'ın yasakladığı hedefleme ölçütleri kullanılamaz. Çocuklara yönelik içeriklerde ve çocuk olduğu bilinen kullanıcılarda Google'ın çocuk güvenliği, yaşa uygun reklam ve kişiselleştirme sınırlamaları ile yürürlükteki mevzuat uygulanır; gerekli durumlarda reklam kişiselleştirmesi veya reklam sunumu kapatılır.</p>
<h3>9.6. Reklam bildirimleri</h3>
<p>Yanıltıcı veya uygunsuz reklamları <a href="https://ografi.com/contacts">OgraFi iletişim kanalı</a> üzerinden bildirebilirsiniz. Google tarafından sunulan reklamlarda mevcutsa Google reklam bilgi veya bildirim simgesi de kullanılabilir. Bildirimlerde reklamın görüldüğü sayfa, tarih ve sorunun açıklaması paylaşılabilir; reklamı yeniden tıklamak gerekmez.</p>
HTML;

            // Keep all administrator-authored sections, placing the new rules before section 10 when possible.
            $updated = preg_replace_callback(
                '~<h[2-6]\b[^>]*>\s*(?:<[^>]+>\s*)*10\.\s*Reklamların İncelenmesi ve Onaylanması~u',
                static fn (array $match): string => $disclosures."\n".$match[0],
                $content,
                1,
                $count
            );

            $content = $count > 0 && $updated !== null ? $updated : $content."\n".$disclosures;
            $content .= '<p><strong>Reklam politikası son güncelleme:</strong> '.now()->format('d.m.Y').'</p>';

            DB::table('site_pages')->where('id', $page->id)->update([
                'content' => $content,
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        // Preserve published disclosures and later editorial changes.
    }
};
