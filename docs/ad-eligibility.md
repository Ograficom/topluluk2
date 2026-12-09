# Merkezi reklam uygunluğu

`App\Support\AdContentSafety` sayfa uygunluğunu (varsayılan kapalı), kampanya uygunluğunu, yerleşim anahtarlarını ve HTML reklam iznini denetler. Akış, başlık, sağ sütun ve ortak reklam kartları aynı kararı kullanır. Yönetici önizlemesi gerçek Google reklamı çalıştırmaz.

`decision()` ve `campaignDecision()` ret nedenini döndürür. Kullanıcıya ait veri veya reklam izinleri loglara yazılmaz.

## AdSense ve çerezler

- Yeni çerez tercihi v2; eski belirsiz TAMAM onayı reklam izni olarak kabul edilmez.
- İzin yoksa, reddedilmişse, süresi geçmişse veya bozuksa HTML reklam kodu yüklenmez.
- Google reklamları yalnızca geçerli yerel pazarlama izninden sonra yüklenir ve tüm uygulama yerleşimleri `requestNonPersonalizedAds=1` ile kişiselleştirilmemiş reklam ister. Sertifikalı CMP yoksa Google bölgesel uygunluğa göre kişiselleştirilmemiş/sınırlı reklam veya hiç reklam vermeyebilir. Yerel izin TCF sinyali değildir.
- `OGRAFI_GOOGLE_CMP_CONFIGURED` yalnızca tanılama işaretidir, bir CMP kurmaz veya sertifikasyonu doğrulamaz. Google AdSense Gizlilik ve mesajlaşma bölümünde gerçek sertifikalı CMP kurulumu ve bölgesel mevzuat uyumu hâlâ gereklidir. Bu değişiklik izin veya politika gerekliliklerini ortadan kaldırmaz.
- Google CMP'nin mevcut dağıtım biçiminin reklam yükleyicisinden bağımsız olarak çalışabildiğini kontrol edin; gerekirse sağlayıcının resmi CMP etiketini kurun. OgraFi çerez tercihi CMP yerine geçmez.
- AdSense otomatik reklamları kapalı tutun; başka bir global reklam kodu eklemeyin. Bu kontrol yalnızca uygulamanın kendi reklam yerleşimlerini yönetir.
- Doğrudan statik sponsorlu reklamlar çerez izninden bağımsız kalır; mevcut ölçüm altyapısının ve dış medyanın gizlilik uygunluğu ayrı değerlendirilmelidir.

Bu uygulama otomatik içerik sınıflandırması, hukuki uygunluk veya AdSense onayı garantisi vermez. İçerik moderasyonu ve reklam olay uç noktalarının sahte trafik koruması ayrıca gereklidir.

Resmi CMP şartları: https://support.google.com/adsense/answer/13554116

Google reklam kişiselleştirme ayarları: https://support.google.com/adsense/answer/7670312
