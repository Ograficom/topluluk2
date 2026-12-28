# OgraFi

OgraFi, kullanıcıların içerik yayımlayabildiği, farklı kanallarda topluluklar oluşturabildiği ve diğer üyelerle etkileşim kurabildiği Laravel tabanlı bir içerik ve topluluk platformudur.

## Ekran görüntüleri

### Ana akış
![OgraFi ana akış](docs/images/screenshot-01-feed.jpg)

### Yazı ayrıntı sayfası
![OgraFi yazı ayrıntı sayfası](docs/images/screenshot-02-post-detail.jpg)

### Keşfet ve kanallar
![OgraFi kanallar sayfası](docs/images/screenshot-03-channels.jpg)

### Kanal ayrıntı sayfası
![OgraFi kanal ayrıntı sayfası](docs/images/screenshot-04-channel-detail.jpg)

## Yönetim paneli

Görüntülerdeki üye, yorum ve sayılar örnek veridir.

### Panel
![Yönetim paneli ana sayfası](docs/images/screenshot-05-admin-dashboard.jpg)

### Yazılar
![Yönetim panelinde yazı listesi](docs/images/screenshot-06-admin-posts.jpg)

### Yorumlar ve bildirim kutusu
![Yönetim panelinde yorumlar ve bildirim kutusu](docs/images/screenshot-07-admin-notifications.jpg)

### Ayarlar
![Yönetim panelinde site markası ayarları](docs/images/screenshot-08-admin-settings.jpg)

### Koyu tema
![Yönetim panelinin koyu teması](docs/images/screenshot-09-admin-dark.jpg)

## Teknoloji altyapısı

- Laravel 12
- Filament 5
- Blade, Tailwind CSS, Vite ve JavaScript
- MySQL/MariaDB veya SQLite

## Kurulum

```bash
git clone https://github.com/Ograficom/topluluk2.git
cd topluluk2
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Veritabanı bağlantısını `.env` dosyasında yapılandırdıktan sonra:

```bash
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Uygulama `http://127.0.0.1:8000` adresinde, yönetim paneli `/admin` yolunda açılır.

## Testler

```bash
php artisan test
```
