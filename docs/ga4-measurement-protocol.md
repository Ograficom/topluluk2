# OgraFi GA4 Measurement Protocol

1. Google Analytics'te Yönetici > Veri toplama ve değiştirme > Veri akışları > ografi.com web akışı > Measurement Protocol API gizli anahtarları > Oluştur. Ad: OgraFi Server. Ölçüm kimliği (G-...) ve gizli anahtarı alın.
2. Gizli anahtarı GitHub, tarayıcı, ekran görüntüsü veya sohbette paylaşmayın. Yalnızca üretim sunucusundaki .env dosyasına ekleyin.

```dotenv
GA4_ENABLED=true
GA4_TAG_ENABLED=true
GA4_MEASUREMENT_ID=G-W4KXGJNQJ4
GA4_API_SECRET=GERCEK_GIZLI_ANAHTAR
```

Önce gizlilik politikasındaki Google Analytics veri işleme açıklamalarını, gerekli yasal izinleri ve Google Analytics web akışındaki gelişmiş ölçüm / Google signals ayarlarını inceleyin. İstenmeyen otomatik ölçümleri önlemek için gelişmiş ölçümü kapatın. Bu entegrasyon reklam kişiselleştirmesini kapalı tutar, Google sertifikalı CMP yerine geçmez.

```bash
sudo -u www php artisan optimize:clear
sudo -u www php artisan queue:restart
sudo -u www php artisan analytics:ga4-check
```

Kontrol komutu yalnızca /debug/mp/collect kullanır; raporlara test etkinliği eklemez ve anahtarın geçerli olduğunu ispatlamaz. Anahtar hatası şüphesinde Google panelinden doğrulayın.

Tarayıcı etiketi yalnızca sorgu parametresi olmayan ana sayfada, geçerli analitik çerez izniyle çalışır. Bu gerçek ana sayfa ziyareti için page_view gönderilir. Measurement Protocol yalnızca yeni, herkese açık, +18 veya spam olmayan, alıntı olmayan gönderinin başarılı kaydında post_published olayı yollar; mevcut Google tag client_id gerekir. Kullanıcı kimliği, e-posta, gönderi başlığı veya içeriği gönderilmez. Tam site sayfa görüntüleme takibi değildir. Kuyrukta 5 dakikadan eski olaylar atılır, otomatik yeniden deneme yapılmaz.

Gerçek doğrulama: kendi gerçek ziyaretinizde analitik izni verin, ana sayfayı açın, ardından normal bir herkese açık gönderi yayımlayın. Google Analytics'te olayları kontrol edin (rapor gecikmesi olabilir). Analitik iznini reddederek ağ isteklerinin ve çerezlerin oluşturulmadığını da doğrulayın. Yayına almadan önce testleri çalıştırın:

```bash
php artisan test --filter=GoogleAnalyticsMeasurementTest
```

Resmi belgeler:
- https://developers.google.com/analytics/devguides/collection/protocol/ga4/sending-events?hl=tr
- https://developers.google.com/analytics/devguides/collection/protocol/ga4/validating-events

Google tag varsayılan ölçüm kimliği `G-W4KXGJNQJ4` ile analitik izni sonrasında çalışır. Tarayıcı etiketi için API gizli anahtarı gerekmez. `GA4_TAG_ENABLED=false` etiketi kapatır; `GA4_ENABLED` yalnızca Measurement Protocol sunucu olaylarını kontrol eder.

## Topluluk etkinlikleri

Tarayıcı etiketi uygun herkese açık gönderi detaylarında `page_view` ve `post_view` gönderir; gönderi başlığı, slug ve sorgu parametreleri gönderilmez. `post_view` gerçek tarayıcı yüklemesidir; kart önizlemeleri dahil değildir. Sunucu API etkinse `sign_up` (doğrulanmış yeni e-posta veya sosyal kayıt), `comment_published`, `post_reaction_added`, `comment_reaction_added`, `pro_subscription_requested` ve `pro_subscription_activated` olayları gönderilir. Yalnız yeni tepkiler sayılır, değiştirme/kaldırma sayılmaz. Test ödeme yolu dahil değildir. PRO onayı, onaydan sonraki üç gün içinde müşterinin kendi izinli ana sayfa veya gönderi ziyaretinde en fazla bir kez kuyruğa alınır; önceki abonelikler geriye dönük gönderilmez. Bu olay satın alma geliri veya ödeme tutarı değildir; API anahtarı ve gerçek GA istemci kimliği gerekir. Kuyruk hatasında tekrar gönderim yapılmaz. Yeni migration gereklidir.

Etiket listesi (`/tags`) için `tags_view`, tekil etiket sayfası için `tag_view` (sabit `/tags/detail` ölçüm yolu), kullanıcı listesi (`/members` ve eski liste adresi) için `members_view` gönderilir. Her biri ayrıca `page_view` üretir. Analitik çerez izni zorunludur; kullanıcı adları, etiket adları ve sorgu değerleri gönderilmez. Profil ve özel hesap sayfaları dahil edilmez.
