# Merkezi reklam uygunluğu

`App\Support\AdContentSafety` sayfa uygunluğunu (varsayılan kapalı), kampanya uygunluğunu, yerleşim anahtarlarını ve HTML reklam iznini denetler. Akış, başlık, sağ sütun ve ortak reklam kartları aynı kararı kullanır. Yönetici önizlemesi gerçek Google reklamı çalıştırmaz.

`decision()` ve `campaignDecision()` ret nedenini döndürür. Kullanıcıya ait veri veya reklam izinleri loglara yazılmaz.

## AdSense ve çerezler

- Yeni çerez tercihi v2; eski belirsiz TAMAM onayı reklam izni olarak kabul edilmez.
- İzin yoksa, reddedilmişse, süresi geçmişse veya bozuksa HTML reklam kodu yüklenmez.
- Google reklamları ayrıca `OGRAFI_GOOGLE_CMP_CONFIGURED` (varsayılan false) ile kapalıdır.
- Bu ayar bir CMP kurmaz veya sertifikasyonu doğrulamaz. Google AdSense Gizlilik ve mesajlaşma bölümünde sertifikalı CMP'yi yayınlayın; gerçek tarayıcıda EEA/Birleşik Krallık/İsviçre kullanıcıları için kabul, ret, geri çekme, TCF sinyalleri ve reklam ağ isteklerini doğrulayın. Ancak bundan sonra sunucu .env dosyasında `OGRAFI_GOOGLE_CMP_CONFIGURED=true` ayarlayın ve yapılandırma önbelleğini temizleyin.
- Google CMP'nin mevcut dağıtım biçiminin reklam yükleyicisinden bağımsız olarak çalışabildiğini kontrol edin; gerekirse sağlayıcının resmi CMP etiketini kurun. OgraFi çerez tercihi CMP yerine geçmez.
- AdSense otomatik reklamları kapalı tutun; başka bir global reklam kodu eklemeyin. Bu kontrol yalnızca uygulamanın kendi reklam yerleşimlerini yönetir.
- Doğrudan statik sponsorlu reklamlar çerez izninden bağımsız kalır; mevcut ölçüm altyapısının ve dış medyanın gizlilik uygunluğu ayrı değerlendirilmelidir.

Bu uygulama otomatik içerik sınıflandırması, hukuki uygunluk veya AdSense onayı garantisi vermez. İçerik moderasyonu ve reklam olay uç noktalarının sahte trafik koruması ayrıca gereklidir.

Resmi CMP şartları: https://support.google.com/adsense/answer/13554116
