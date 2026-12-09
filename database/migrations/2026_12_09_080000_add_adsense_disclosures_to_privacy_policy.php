<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $page = DB::table('site_pages')->where('slug', 'privacy-policy')->lockForUpdate()->first();

            // Preserve the existing administrator-authored policy and its publication settings.
            if (! $page || ! filled($page->content)) {
                return;
            }

            $content = (string) $page->content;
            if (str_contains($content, 'Google AdSense ve reklam verileri')) {
                return;
            }

            $content = str_replace(
                [
                    'İleride reklam veya pazarlama hizmetleri kullanılması durumunda, gerekli bilgilendirme ve hukuki şartlar sağlanarak uygulanabilir.',
                    'Bu alanlardaki bilgiler, platformun gerçek işletmecisine ait bilgilerle doldurulmalıdır.',
                    '[KVKK başvuru e-posta adresi]',
                ],
                [
                    'Reklam ve pazarlama hizmetleri kapsamında, aşağıda açıklanan reklam çerezleri ve benzeri teknolojiler ilgili hukuki şartlar sağlanarak kullanılabilir.',
                    '',
                    'Başvuru kanalları hakkında bilgi almak için <a href="https://ografi.com/contacts">OgraFi iletişim sayfasını</a> kullanabilirsiniz.',
                ],
                $content
            );

            // Avoid an inaccurate "E-posta:" label in the existing contact paragraph.
            $content = str_replace('E-posta: Başvuru kanalları hakkında bilgi almak', 'Başvuru kanalları hakkında bilgi almak', $content);

            $advertising = <<<'HTML'
<h3>8.1. Google AdSense ve reklam verileri</h3>
<p>OgraFi, reklam alanlarının işletilmesi ve hizmetlerinin finansmanı amacıyla Google AdSense ve üçüncü taraf reklam teknolojilerinden yararlanabilir. Bu hizmetler etkin olduğunda Google ve diğer reklam sağlayıcıları, OgraFi'ye veya başka internet sitelerine yaptığınız önceki ziyaretlere dayanarak reklam göstermek için çerezler kullanabilir. Google ve reklam ortakları, reklam çerezleri aracılığıyla OgraFi ve diğer sitelerdeki ziyaretlerinize göre kişiselleştirilmiş reklam sunabilir.</p>
<p>Reklam sunumu sırasında Google ve diğer üçüncü taraflar tarayıcınıza çerez yerleştirebilir, mevcut çerezleri okuyabilir ve web işaretçileri (web beacon), reklam pikselleri, IP adresleri, cihaz veya tarayıcı bilgileri ve diğer çevrim içi tanımlayıcılar aracılığıyla bilgi toplayabilir. Reklam görüntülemeleri, tıklamalar ve ziyaret bilgileri; reklam seçimi ve sunumu, reklam performansının ölçülmesi, sıklık kontrolü, güvenlik ve geçersiz reklam trafiğinin önlenmesi amacıyla işlenebilir.</p>
<p>Reklam hizmeti kullanıldığında bu teknik ve kullanım verileri, söz konusu amaçlarla Google ve etkin reklam teknolojisi sağlayıcıları tarafından toplanabilir, kullanılabilir veya bu sağlayıcılarla paylaşılabilir. Bu işlemlerde kişisel verilerin yurt dışına aktarılması söz konusu olduğunda ilgili mevzuatın aktarım şartları uygulanır. Açık rıza gereken reklam işlemleri, geçerli rıza alınmadan gerçekleştirilmemelidir. Kişiselleştirilmemiş reklamlar da güvenlik, sıklık kontrolü ve ölçüm gibi amaçlarla çerez veya benzeri teknolojiler kullanabilir.</p>
<p>Google'ın iş ortaklarının sitelerinde ve uygulamalarında verileri nasıl işlediğine ilişkin ayrıntılar: <a href="https://policies.google.com/technologies/partner-sites?hl=tr">Google'ın iş ortağı sitelerinde veri kullanımı</a>. Ayrıca <a href="https://policies.google.com/privacy?hl=tr">Google Gizlilik Politikası</a> ve <a href="https://policies.google.com/technologies/ads?hl=tr">Google reklam teknolojileri</a> incelenebilir.</p>
<p>Google AdSense üzerinden başka reklam ağları veya teknoloji sağlayıcıları etkinleştirilirse, bu sağlayıcıların kimlikleri ve ilgili gizlilik veya tercih bağlantıları reklam rıza arayüzünde ve gerekli olduğu ölçüde bu politikada açıklanır. Google'ın <a href="https://support.google.com/adsense/answer/9012903?hl=tr">reklam teknolojisi sağlayıcıları hakkındaki bilgilerine</a> de ulaşabilirsiniz.</p>
<h3>8.2. Reklam ve çerez tercihleri</h3>
<p>Google reklam kişiselleştirmesini <a href="https://myadcenter.google.com/?hl=tr">Google Reklam Merkezim</a> üzerinden kapatabilir veya yönetebilirsiniz. Bazı diğer reklam sağlayıcılarının kişiselleştirme tercihleri için <a href="https://www.aboutads.info/choices/">AboutAds reklam tercihleri</a> sayfasını kullanabilirsiniz.</p>
<p>OgraFi'nin çerez tercihleri arayüzü üzerinden isteğe bağlı çerez kategorilerini yönetebilir, verdiğiniz izni geri çekebilir veya tarayıcı ayarlarınızdan çerezleri silebilir ve engelleyebilirsiniz. Kişiselleştirmeyi kapatmanız reklamların tamamının kaldırılması anlamına gelmez. Zorunlu çerezleri engellemeniz bazı site işlevlerini etkileyebilir.</p>
<p>Avrupa Ekonomik Alanı, Birleşik Krallık ve İsviçre'de Google reklam hizmeti sunulurken Google'ın geçerli kullanıcı rızası ve sertifikalı rıza yönetim platformu (CMP) gerekliliklerinin uygulanması gerekir. Rıza gerektiğinde kullanıcıya reklam sağlayıcıları, amaçlar ve rıza tercihleri açıklanır; rıza geri çekilebilir.</p>
HTML;

            // Place the disclosure inside the existing cookie chapter if its next heading is present.
            $updated = preg_replace_callback(
                '~<h([2-6])\b[^>]*>\s*(?:<[^>]+>\s*)*9\.\s*Kullanıcı Tarafından Paylaşılan İçerikler~u',
                static fn (array $match): string => $advertising."\n".$match[0],
                $content,
                1,
                $count
            );
            $content = $count > 0 && $updated !== null ? $updated : $content."\n".$advertising;

            $content .= '<p><strong>Reklam ve çerez açıklamalarının son güncellenme tarihi:</strong> '.now()->format('d.m.Y').'</p>';

            DB::table('site_pages')->where('id', $page->id)->update([
                'content' => $content,
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        // Intentionally retain published privacy disclosures and any subsequent editorial changes.
    }
};
