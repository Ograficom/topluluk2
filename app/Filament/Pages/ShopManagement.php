<?php

namespace App\Filament\Pages;

use App\Models\ShopSetting;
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

    public function mount(): void
    {
        abort_unless(auth()->user()?->is_admin, 403);
        $this->form->fill(ShopSetting::settings());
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
                            TextInput::make('name')->label('Ürün adı')->required()->maxLength(160),
                            TextInput::make('slug')->label('Bağlantı adı')->required()->maxLength(160)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D')->distinct()
                                ->helperText('Örnek: kablosuz-kulaklik. Değiştirirseniz ürün bağlantısı da değişir.'),
                            Select::make('category')->label('Kategori')->options($categories)->required(),
                            Select::make('icon')->label('Görsel yoksa simge')->options($this->icons())->default('shopping-bag')->required(),
                            TextInput::make('price')->label('Fiyat (TL)')->numeric()->minValue(0)->maxValue(99999999)->step(0.01)
                                ->helperText('Boş bırakılırsa fiyat gösterilmez. Satış sistemi henüz aktif değil.'),
                            Toggle::make('enabled')->label('Mağazada göster')->default(true),
                            $this->imageField('products'),
                            Textarea::make('description')->label('Ürün açıklaması')->required()->maxLength(10000)->rows(4)->columnSpanFull(),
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
            ])->columnSpanFull(),
        ])->statePath('data');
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

        foreach (['products' => $products, 'slides' => $slides] as $directory => $items) {
            foreach ($items as $item) {
                if (filled($item['image'] ?? null) && ! ShopSetting::imageUrl($item['image'], $directory)) {
                    throw ValidationException::withMessages(['data.'.$directory => 'Geçersiz görsel yolu. Görseli tekrar yükleyin.']);
                }
            }
        }

        $settings = ShopSetting::query()->find(1) ?? new ShopSetting();
        $settings->id = 1;
        $settings->products = $products;
        $settings->slides = $slides;
        $settings->save();

        Notification::make()->title('Shop ayarları kaydedildi.')->success()->send();
    }
}
