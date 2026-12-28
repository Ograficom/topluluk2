<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema as DatabaseSchema;

class AdvertisementPricing extends Page
{
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Reklam ayarları';
    protected static ?string $title = 'Reklam ayarları';
    protected static ?int $navigationSort = 5;
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected string $view = 'filament.pages.advertisement-pricing';

    public ?array $data = [];

    public bool $advertisementCreationEnabled = true;

    public function mount(): void
    {
        $this->advertisementCreationEnabled = SiteSetting::advertisementCreationEnabled();
        $this->form->fill([
            'advertisement_daily_price' => SiteSetting::current()?->advertisement_daily_price ?? 200,
        ]);
    }

    public function toggleAdvertisementCreation(): void
    {
        abort_unless(auth()->user()?->is_admin, 403);

        if (! DatabaseSchema::hasColumn('site_settings', 'advertisement_creation_enabled')) {
            Notification::make()->title('Önce veritabanı migrasyonunu çalıştırın.')->danger()->send();
            return;
        }

        $settings = SiteSetting::query()->firstOrNew(['id' => 1]);
        $settings->advertisement_creation_enabled = ! SiteSetting::advertisementCreationEnabled();
        $settings->save();
        $this->advertisementCreationEnabled = (bool) $settings->advertisement_creation_enabled;

        Notification::make()->title($this->advertisementCreationEnabled ? 'Reklam oluşturma açıldı.' : 'Reklam oluşturma kapatıldı.')->success()->send();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Günlük reklam ücreti')
                    ->description('Reklam başvuru formundaki toplam ücret, seçilen yayın süresi ile bu günlük fiyat çarpılarak hesaplanır.')
                    ->schema([
                        TextInput::make('advertisement_daily_price')
                            ->label('1 günlük reklam ücreti (₺)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(1000000)
                            ->step(0.01)
                            ->required()
                            ->suffix('₺')
                            ->helperText('Örnek: 200 TL/gün. 7 günlük reklamın ücreti otomatik olarak 1.400 TL olur.')
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $settings = SiteSetting::query()->firstOrNew(['id' => 1]);
        $settings->advertisement_daily_price = $data['advertisement_daily_price'];
        $settings->save();

        Notification::make()
            ->title('Reklam fiyatı kaydedildi.')
            ->success()
            ->send();
    }
}
