<?php

namespace App\Filament\Pages;

use App\Models\ShopSetting;
use App\Support\ShopOrders;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Schema as DatabaseSchema;
use Illuminate\Validation\ValidationException;

class ShopManagement extends Page
{
    protected static ?string $slug = 'shop-management';
    protected static ?string $navigationLabel = 'Shop yönetimi';
    protected static ?string $title = 'Shop yönetimi';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?int $navigationSort = 12;
    protected string $view = 'filament.pages.shop-management';

    public ?array $data = [];
    public bool $shopEnabled = false;

    /** Sayfa açıldığındaki stoklar: yönetici değiştirmediyse kayıtta siparişlerin düştüğü güncel stok korunur. */
    public array $loadedStock = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->is_admin, 403);
        $this->shopEnabled = ShopSetting::isPublicEnabled();
        $this->fillFromDatabase();
    }

    /** Formu kayıttaki ürünler, slaytlar ve yasal metinlerle doldurur; kayıttan sonra da çağrılır ki stok güncel görünsün. */
    private function fillFromDatabase(): void
    {
        $settings = ShopSetting::settings();
        $settings['products'] = array_map(function (array $product): array {
            $product['images'] = ShopSetting::productImagePaths($product);

            return $product;
        }, $settings['products'] ?? []);
        $settings['featured_products'] = collect($settings['products'] ?? [])
            ->filter(fn (array $product): bool => (bool) ($product['featured'] ?? false))
            ->pluck('slug')->values()->all();
        $this->loadedStock = collect($settings['products'] ?? [])->filter(fn (array $p): bool => isset($p['slug']))
            ->mapWithKeys(fn (array $p): array => [$p['slug'] => $p['stock'] ?? null])->all();
        $settings['legal'] = ShopOrders::legal();
        $this->form->fill($settings);
    }

    private function icons(): array
    {
        return [
            'shopping-bag' => 'Alışveriş çantası',
            'headphones' => 'Kulaklık',
            'gift' => 'Hediye',
            'monitor' => 'Bilgisayar',
            'notebook-pen' => 'Kırtasiye',
            'book-open' => 'Kitap',
            'discount-10' => '%10 İndirim',
        ];
    }

    private function imageField(string $directory): FileUpload
    {
        return FileUpload::make('image')
            ->label('Görsel')
            ->disk('public')
            ->directory('shop/'.$directory)
            ->visibility('public')
            ->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
            ->maxSize(5120)
            ->columnSpanFull();
    }

    public function form(Schema $schema): Schema
    {
        $categories = collect(config('shop.categories', []))->map(fn (array $category): string => $category[0])->all();

        return $schema->components([
            Tabs::make('Shop yönetimi')->tabs([
                Tab::make('Ürünler')->icon('heroicon-o-shopping-bag')->schema([
                    Repeater::make('products')->label('Ürünler')
                        ->addActionLabel('Ürün ekle')
                        ->itemLabel(fn (array $state): string => $state['name'] ?? 'Yeni ürün')
                        ->schema([
                            TextInput::make('name')->label('Ürün adı')->required()->maxLength(160)->live(onBlur: true),
                            TextInput::make('slug')->label('Bağlantı adı')->required()->maxLength(160)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D')->distinct()->live(onBlur: true)
                                ->helperText('Örnek: kablosuz-kulaklik. Değiştirirseniz ürün bağlantısı da değişir.'),
                            Select::make('category')->label('Kategori')->options($categories)->required(),
                            Select::make('icon')->label('Görsel yoksa simge')->options($this->icons())->default('shopping-bag')->required(),
                            TextInput::make('price')->label('Fiyat (TL)')->numeric()->minValue(0)->maxValue(99999999)->step(0.01)
                                ->helperText('Boş bırakılırsa fiyat gösterilmez ve ürün sipariş edilemez.'),
                            TextInput::make('old_price')->label('İndirim öncesi fiyat (TL)')->numeric()->minValue(0)->maxValue(99999999)->step(0.01)
                                ->helperText('Gerçek indirim öncesi fiyatı girin. Boşsa ürün indirimli sayılmaz. Güncel fiyattan yüksek olmalıdır.'),
                            TextInput::make('stock')->label('Stok miktarı')->numeric()->minValue(0)->maxValue(99999999)->rules(['integer'])
                                ->helperText('Boş bırakılırsa stok belirtilmedi olarak gösterilir ve sınırsız satılır. Siparişler stoku düşürür, iptaller geri koyar.'),
                            Toggle::make('enabled')->label('Mağazada göster')->default(true),
                            Select::make('image_fit')->label('Fotoğraf yerleşimi')->default('cover')
                                ->options(['cover' => 'Kartı doldursun', 'contain' => 'Ortada dursun (beyaz zeminli ürün fotoğrafı)'])
                                ->helperText('Beyaz zeminde çekilmiş ürünlerde "Ortada dursun" daha iyi görünür.'),
                            FileUpload::make('images')
                                ->label('Ürün fotoğrafları')
                                ->disk('public')->directory('shop/products')->visibility('public')
                                ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                                ->multiple()->reorderable()->maxFiles(ShopSetting::MAX_PRODUCT_IMAGES)->maxSize(5120)
                                ->helperText('En fazla 10 fotoğraf, her biri 5 MB. İlk fotoğraf kapak olarak kullanılır. Sürükleyerek sıralayabilirsiniz.')
                                ->columnSpanFull(),
                            Textarea::make('short_description')->label('Kısa açıklama')->maxLength(220)->rows(2)->columnSpanFull()
                                ->helperText('Yalnızca ürün adının altında gösterilir. Boş bırakılırsa gösterilmez.'),
                            Textarea::make('description')->label('Tam açıklama')->required()->maxLength(10000)->rows(8)->columnSpanFull()
                                ->helperText('Yalnızca Ürün hakkında bölümünde gösterilir.'),
                        ])->columns(2)->defaultItems(0)->maxItems(200)->reorderable()->collapsible()->collapsed()->columnSpanFull(),
                ]),
                Tab::make('Slaytlar')->icon('heroicon-o-photo')->schema([
                    Repeater::make('slides')->label('Ana sayfa slaytları')->addActionLabel('Slayt ekle')
                        ->itemLabel(fn (array $state): string => $state['title'] ?? 'Yeni slayt')
                        ->schema([
                            TextInput::make('caption')->label('Üst başlık')->maxLength(100),
                            TextInput::make('title')->label('Başlık')->required()->maxLength(160),
                            Textarea::make('description')->label('Açıklama')->maxLength(500)->rows(3)->columnSpanFull(),
                            Select::make('icon')->label('Görsel yoksa simge')->options($this->icons())->default('shopping-bag')->required(),
                            Toggle::make('enabled')->label('Slaytı göster')->default(true),
                            $this->imageField('slides'),
                        ])->columns(2)->defaultItems(0)->maxItems(20)->reorderable()->collapsible()->collapsed()->columnSpanFull(),
                ]),
                Tab::make('Öne çıkan ürünler')->icon('heroicon-o-star')->schema([
                    Select::make('featured_products')
                        ->label('Akışta gösterilecek ürünler')
                        ->multiple()->searchable()->maxItems(12)
                        ->options(fn (): array => $this->featuredProductOptions())
                        ->helperText('En fazla 12 ürün seçin. Yayındaki ürünler her dört yazıdan sonra akışta görünür. Gizlenen veya silinen ürünler gösterilmez. Seçimi boş bırakırsanız kart görünmez.')
                        ->columnSpanFull(),
                ]),
                Tab::make('Satış ve yasal metinler')->icon('heroicon-o-scale')->schema([
                    TextInput::make('legal.seller_name')->label('Satıcı unvanı')->required()->maxLength(200),
                    TextInput::make('legal.seller_mersis')->label('MERSİS ya da vergi no')->maxLength(60),
                    TextInput::make('legal.seller_phone')->label('Telefon')->maxLength(40),
                    TextInput::make('legal.seller_email')->label('E-posta')->email()->maxLength(160),
                    Textarea::make('legal.seller_address')->label('Adres')->maxLength(500)->rows(2)->columnSpanFull(),
                    TextInput::make('legal.kvkk_url')->label('KVKK aydınlatma metni bağlantısı')->url()->maxLength(300),
                    TextInput::make('legal.returns_url')->label('İade ve cayma bilgisi bağlantısı')->url()->maxLength(300),
                    Textarea::make('legal.pre_information')->label('Ön bilgilendirme formu')->required()->maxLength(30000)->rows(16)->columnSpanFull()
                        ->helperText('Alıcı ödeme sayfasında bunu okuyup onaylar; siparişe kopyası kaydedilir ve e-postayla gider. Süslü parantezli alanları sistem doldurur: {satici_unvan} {satici_adres} {satici_telefon} {satici_eposta} {satici_mersis} {alici} {alici_telefon} {alici_eposta} {teslimat_adresi} {siparis_kodu} {tarih} {urunler} {toplam} {odeme}. Metnin hukuki içeriği size aittir.'),
                    Textarea::make('legal.contract')->label('Mesafeli satış sözleşmesi')->required()->maxLength(30000)->rows(16)->columnSpanFull()
                        ->helperText('Aynı alanlar burada da kullanılabilir.'),
                ])->columns(2),
            ])->columnSpanFull(),
        ])->statePath('data');
    }

    private function featuredProductOptions(): array
    {
        $options = collect($this->data['products'] ?? [])
            ->filter(fn (array $product): bool => filled($product['slug'] ?? null) && filled($product['name'] ?? null))
            ->mapWithKeys(fn (array $product): array => [$product['slug'] => $product['name']])
            ->all();

        // Allow removing or renaming a previously selected product in the same save.
        foreach ($this->data['featured_products'] ?? [] as $slug) {
            if (is_string($slug) && ! isset($options[$slug])) {
                $options[$slug] = $slug.' (kayıtta kaldırılır)';
            }
        }

        return $options;
    }

    public function toggleShop(): void
    {
        abort_unless(auth()->user()?->is_admin, 403);
        if (! DatabaseSchema::hasColumn('shop_settings', 'public_enabled')) {
            Notification::make()->title('Önce Shop veritabanı migrasyonunu çalıştırın.')->danger()->send();
            return;
        }

        $this->shopEnabled = ! ShopSetting::isPublicEnabled();
        ShopSetting::setPublicEnabled($this->shopEnabled);

        Notification::make()
            ->title($this->shopEnabled ? 'Shop yayına açıldı.' : 'Shop yayından kaldırıldı.')
            ->success()->send();
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->is_admin, 403);
        if (! DatabaseSchema::hasTable('shop_settings')) {
            Notification::make()->title('Önce Shop veritabanı migrasyonu çalıştırılmalıdır.')->danger()->send();
            return;
        }

        $data = $this->form->getState();
        $products = array_values($data['products'] ?? []);
        $slides = array_values($data['slides'] ?? []);
        $slugs = array_column($products, 'slug');
        if (count($slugs) !== count(array_unique($slugs))) {
            throw ValidationException::withMessages(['data.products' => 'Her ürünün bağlantı adı farklı olmalıdır.']);
        }

        foreach ($products as &$product) {
            if (filled($product['old_price'] ?? null) && (!is_numeric($product['price'] ?? null) || (float) $product['old_price'] <= (float) $product['price'])) {
                throw ValidationException::withMessages(['data.products' => 'İndirim öncesi fiyat, güncel fiyattan yüksek olmalıdır.']);
            }
            $paths = $product['images'] ?? [];
            if (! is_array($paths) || count($paths) > ShopSetting::MAX_PRODUCT_IMAGES) {
                throw ValidationException::withMessages(['data.products' => 'Her ürün için en fazla 10 fotoğraf yükleyebilirsiniz.']);
            }
            foreach ($paths as $path) {
                if (! is_string($path) || ! ShopSetting::imageUrl($path, 'products')) {
                    throw ValidationException::withMessages(['data.products' => 'Geçersiz ürün fotoğrafı. Fotoğrafı tekrar yükleyin.']);
                }
            }
            $product['images'] = ShopSetting::productImagePaths(['images' => $paths]);
            $product['image'] = $product['images'][0] ?? null;
        }
        unset($product);

        foreach ($slides as $slide) {
            if (filled($slide['image'] ?? null) && (! is_string($slide['image']) || ! ShopSetting::imageUrl($slide['image'], 'slides'))) {
                throw ValidationException::withMessages(['data.slides' => 'Geçersiz görsel yolu. Görseli tekrar yükleyin.']);
            }
        }

        $featured = array_values(array_intersect($data['featured_products'] ?? [], $slugs));
        foreach ($products as &$product) {
            $product['featured'] = in_array($product['slug'], $featured, true);
        }
        unset($product);

        // Siparişler stoku kayıttaki listede düşürür. Yöneticinin değiştirmediği stok alanı, sayfa açıkken gelen
        // siparişlerin eksilttiği güncel değeri korur; değiştirdiği alan ise onun girdiği değer olur.
        $currentStock = collect(ShopSetting::settings()['products'] ?? [])->filter(fn ($p): bool => is_array($p) && isset($p['slug']))
            ->mapWithKeys(fn (array $p): array => [$p['slug'] => $p['stock'] ?? null])->all();
        foreach ($products as &$product) {
            $slug = $product['slug'] ?? null;
            if ($slug !== null && array_key_exists($slug, $this->loadedStock) && array_key_exists($slug, $currentStock)
                && (string) ($product['stock'] ?? '') === (string) ($this->loadedStock[$slug] ?? '')) {
                $product['stock'] = $currentStock[$slug];
            }
        }
        unset($product);

        $settings = ShopSetting::query()->find(1) ?? new ShopSetting();
        $settings->id = 1;
        $settings->products = $products;
        $settings->slides = $slides;
        if (DatabaseSchema::hasColumn('shop_settings', 'legal')) {
            $settings->legal = array_intersect_key($data['legal'] ?? [], array_flip(ShopOrders::LEGAL_FIELDS));
        }
        $settings->save();
        $this->fillFromDatabase();

        Notification::make()->title('Shop ayarları kaydedildi.')->success()->send();
    }
}
