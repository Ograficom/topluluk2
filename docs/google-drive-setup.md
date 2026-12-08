# OgraFi Google Drive kurulumu

- Canlı MariaDB sunucuda kalır; Google Drive veritabanı motoru değildir.
- local ve public diskleri korunur. Varsayılan disk Google Drive yapılmaz.
- İlk bağlantı Drive içinde OGRAFI_STORAGE ana klasörünü oluşturur.
- Bu aşama mevcut medyayı taşımaz ve silmez.

## OAuth ayarları

Authorized JavaScript origin: https://ografi.com

Authorized redirect URI: https://ografi.com/admin/google-drive/callback

Scope: https://www.googleapis.com/auth/drive.file

OAuth Client type: Web application. Test sırasında Gmail hesabını OAuth Audience > Test users listesine ekleyin. Üretim öncesinde Google OAuth yayınlama/doğrulama gerekliliklerini tamamlayın.

## Kurulum

```bash
composer install --no-interaction --prefer-dist --optimize-autoloader
```

Sunucu .env dosyasına ekleyin (değerleri Git'e göndermeyin):

```dotenv
GOOGLE_DRIVE_ENABLED=true
GOOGLE_DRIVE_CLIENT_ID=
GOOGLE_DRIVE_CLIENT_SECRET=
GOOGLE_DRIVE_REDIRECT_URI=https://ografi.com/admin/google-drive/callback
GOOGLE_DRIVE_ROOT_FOLDER=OGRAFI_STORAGE
GOOGLE_DRIVE_BACKUP_ENABLED=false
GOOGLE_DRIVE_PRUNE_ENABLED=false
GOOGLE_DRIVE_BACKUP_RETENTION=30
GOOGLE_DRIVE_RESTORE_USERNAME=
GOOGLE_DRIVE_RESTORE_PASSWORD=
# Optional: absolute paths if mysql client binaries are not in PATH
# MYSQLDUMP_PATH=/usr/bin/mysqldump
# MYSQL_PATH=/usr/bin/mysql
```

Yedekleme için sunucuda PHP sodium eklentisi, Symfony Process'in kullanabildiği process başlatma desteği ve MariaDB/MySQL istemci araçları (mysqldump, mysql) bulunmalıdır. Komutlar yalnızca MySQL/MariaDB bağlantısını destekler.

Ardından:

```bash
php artisan migrate --force
php artisan optimize:clear
php artisan schedule:list
```

Yönetim panelinde /admin/google-drive-settings sayfasını açıp Google hesabını bağlayın.

## Şifreli veritabanı yedekleme

Google Drive bağlantısı kurulduktan sonra GOOGLE_DRIVE_BACKUP_ENABLED=true yapın ve yapılandırma önbelleğini temizleyin. İlk yedeği elle alın, ayrı veritabanına geri yükleme testi yapın. Silmeyi bu test geçmeden açmayın:

```bash
php artisan google-drive:backup
```

Komut MariaDB veritabanını mysqldump ile alır, dosyayı XChaCha20-Poly1305 secretstream ile akış halinde şifreler ve Drive kök klasörüne ografi-db-*.sql.enc adıyla yükler. Geçici SQL ve şifreli dosyalar işlem sonunda sunucudan silinir. Geçici dosyalar yalnızca sunucu hesabına açık izinlerle tutulur.

Şifreleme anahtarı mevcut Laravel APP_KEY değerinden türetilir. **APP_KEY değişirse veya kaybolursa eski yedekler çözülemez.** APP_KEY'i güvenli ve Drive hesabından bağımsız bir yerde saklayın.

Günlük yedekleme Türkiye saatiyle 02:00'de, saklama süresi dolan yedeklerin temizliği 02:30'da planlanır. Entegrasyon, yedekleme ve silme ayrı ayrı etkinleştirilmeden ilgili görev çalışmaz. En yeni yedek saklama süresinden bağımsız korunur. Sunucunun cron tablosunda Laravel scheduler dakikada bir çalışmalıdır:

```cron
* * * * * cd /www/wwwroot/ografi.com && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

PHP ve proje yollarını sunucudaki gerçek konumlara göre düzenleyin. Elle eski yedek temizliği:

```bash
php artisan google-drive:prune
# Önizleme ve geri yükleme testi doğrulandıktan sonra:
# GOOGLE_DRIVE_PRUNE_ENABLED=true (ve config cache temizliği)
php artisan google-drive:prune --execute
```

## Geri yükleme testi

Önce MariaDB'de boş bir test veritabanı oluşturun. Canlı veritabanı adını hedef olarak kullanmayın. Yalnızca test veritabanında yetkili, global veya canlı veritabanı yetkisi bulunmayan ayrı bir MariaDB kullanıcısı oluşturun. Bu hesabın bilgilerini sunucunun .env dosyasında GOOGLE_DRIVE_RESTORE_USERNAME ve GOOGLE_DRIVE_RESTORE_PASSWORD alanlarına ekleyin; canlı veritabanı kullanıcısı veya root kabul edilmez. Mevcut rutin/olaylar ve tablolar kontrol edilir. Mümkünse geri yükleme denemesini izole bir test sunucusunda yapın; dump içindeki DEFINER ifadeleri ayrı kullanıcının yetki sınırları nedeniyle geri yükleme hatasına yol açabilir. Ardından Google Drive dosya kimliği ile:

```bash
php artisan google-drive:restore DRIVE_FILE_ID ografi_restore_test --confirm-target
```

Komut hedef veritabanı adının canlı veritabanından farklı olduğunu doğrular ve hedefte tablo varsa işlemi durdurur. Hedef veritabanı önceden oluşturulmuş ve boş olmalıdır. Geri yükleme, Google Drive dosyasının kimliğini kullanır; Drive'daki dosya adı tek başına yeterli değildir.

## Önemli

Bu ilk aşama bağlantı temelidir. Mevcut uygulamada bazı dosyalar public URL, local path ve doğrudan Storage::path() ile kullanılıyor. Bu yüzden tüm medyayı taşımadan önce her özellik için Drive file ID tabanlı erişim, yetkilendirme, CDN/cache ve resumable upload katmanı eklenmelidir. Büyük dosyalar PHP belleğine bütünüyle alınmamalıdır. Yedekler Drive'a yüklenmeden önce şifrelenmeli ve geri yükleme testi yapılmalıdır.

Access/refresh tokenları Eloquent encrypted casts ile şifrelenir. APP_KEY kaybedilirse tokenlar çözülemez.


## Şifreli sistem ve medya yedeği

Veritabanı yedeğinden ayrı bir tar.gz.enc arşivi oluşturulur. Proje dizinindeki kaynak kodları, .env, public ve storage/app içindeki medya ve belgeler dahil edilir. Vendor, node_modules, .git, loglar, önbellekler ve geçici yedek/geri yükleme dosyaları hariç tutulur. Sembolik bağlantılar arşivlenir ancak hedefleri takip edilmez; proje dışındaki medya veya harici diskler dahil değildir.

Varsayılan Nginx kapsamı: aaPanel ana nginx.conf, ografi.com sanal sunucu, rewrite, extension ve well-known yapılandırmaları. Eksik veya okunamayan bir yol yedeklemeyi başarısız yapar; GOOGLE_DRIVE_NGINX_PATHS ile virgülle ayrılmış mutlak yollar belirlenebilir. TLS özel anahtarları ve diğer siteler yedeklenmez. Diğer sunucu yapılandırmaları ve veritabanı bu arşivin parçası değildir.

Sunucuda GNU tar, gzip, sodium ve arşivleme + şifreleme için yeterli boş disk alanı gerekir (geçici olarak sıkıştırılmış arşivin yaklaşık iki katı). Manuel komut ve scheduler aynı, gerekli dosyalara okuma izni olan kullanıcıyla çalıştırılmalıdır. Dosyalar canlı değişirse tar hata verebilir; başarısız arşiv yüklenmez. Bu işlem anlık, atomik bir sunucu snapshot'ı değildir.

.env dosyasında GOOGLE_DRIVE_SYSTEM_BACKUP_ENABLED=true yapın, ardından:

```bash
php artisan optimize:clear
php artisan google-drive:system-backup
php artisan schedule:list
```

Türkiye saatiyle 03:00'te her gün çalışır. Dosya adı ografi-system-*.tar.gz.enc biçimindedir; veritabanı yedekleri eskisi gibi 02:00'de alınır. Sistem arşivleri otomatik silinmez. Drive kotasını ve arşiv boyutunu takip edin.

APP_KEY'i Drive dışında güvenli ve bağımsız bir yerde saklayın. .env arşivin içinde şifreli olsa da arşivi açmak için eski APP_KEY gereklidir. Google Drive hesabından indirilen sistem yedeğini izole test ortamında, aynı APP_KEY ile doğrulayın:

```bash
php artisan google-drive:system-decrypt /private/path/ografi-system-EXAMPLE.tar.gz.enc
```

Komut şifreyi doğrular ve yeni özel bir dizinde tar.gz dosyası oluşturur; canlı projeye dosya açmaz veya üzerine yazmaz. Çıktıdaki yolu kullanarak tar -tzf ile içeriği inceleyin; yalnızca ayrı test dizinine açın ve açık arşivi işlem sonunda güvenli şekilde silin. Tam felaket kurtarma provasında ayrı SQL yedeğini de geri yükleyin.
