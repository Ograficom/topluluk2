<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Support\NewYearMode;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Schema as DatabaseSchema;

class NewYearManagement extends Page
{
    protected static ?string $slug = 'new-year-management';
    protected static string|\UnitEnum|null $navigationGroup = 'Ayarlar';
    protected static ?string $navigationLabel = 'Yeni yıl modu';
    protected static ?string $title = 'Yeni yıl modu';
    protected static ?int $navigationSort = 20;
    protected string $view = 'filament.pages.new-year-management';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(NewYearMode::settings(SiteSetting::current()));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Yeni yıl yönetimi')
                ->tabs([
                    Tab::make('Yeni yıl modu')
                        ->icon('heroicon-o-cog-6-tooth')
                        ->schema([
                            Section::make('Yeni yıl modu')
                                ->description('Etkinleştirdiğinizde seçilen tarihlerde web ve mobil görünümde çalışır. Saat dilimi: Türkiye.')
                                ->schema([
                                    Toggle::make('enabled')->label('Yeni yıl modu aktif'),
                                    TextInput::make('target_year')->label('Kutlanacak yıl')->required()->integer()->minValue(2027)->maxValue(2100),
                                    DatePicker::make('start_date')->label('Başlangıç tarihi')->required(),
                                    DatePicker::make('end_date')->label('Bitiş tarihi (dahil)')->required()->afterOrEqual('start_date'),
                                ])->columns(2),
                        ]),
                    Tab::make('Görsel efektler')
                        ->icon('heroicon-o-sparkles')
                        ->schema([
                            Section::make('Görsel efektler')
                                ->schema([
                                    Toggle::make('snow')->label('Kar yağışı'),
                                    Toggle::make('lights')->label('Header üzerinde yılbaşı ışıkları'),
                                    Toggle::make('logo')->label('Logo üzerinde yılbaşı şapkası'),
                                    Toggle::make('countdown')->label('Ana sayfada geri sayım ve kutlama kartı'),
                                    Toggle::make('confetti')->label('1 Ocak kutlama konfetisi'),
                                    Toggle::make('corner_scene')->label('Sağ altta karlı çam ağacı ve hediyeler'),
                                ])->columns(2),
                        ]),
                    Tab::make('2026’da yaptıklarımız')
                        ->icon('heroicon-o-calendar-days')
                        ->schema([
                            Section::make('2026’da yaptıklarımız')
                                ->description('Geri sayım kartındaki butonu ve herkese açık yıllık değerlendirme sayfasını yönetin. Sayfa yeni yıl modu bitse de yayında kalır.')
                                ->schema([
                                    Toggle::make('review_enabled')->label('2026 değerlendirme sayfası yayında'),
                                    TextInput::make('review_button')->label('Geri sayım kartındaki buton')->required()->maxLength(60),
                                    TextInput::make('review_title')->label('Sayfa başlığı')->required()->maxLength(150)->columnSpanFull(),
                                    Textarea::make('review_intro')->label('Giriş yazısı')->required()->rows(4)->maxLength(3000)->columnSpanFull(),
                                    Repeater::make('review_stats')->label('Rakamlarla 2026')->addActionLabel('İstatistik ekle')
                                        ->schema([
                                            TextInput::make('value')->label('Değer')->required()->maxLength(40),
                                            TextInput::make('label')->label('Açıklama')->required()->maxLength(100),
                                        ])->columns(2)->defaultItems(0)->maxItems(12)->reorderable()->collapsible()->columnSpanFull(),
                                    Repeater::make('review_milestones')->label('Öne çıkan gelişmeler')->addActionLabel('Gelişme ekle')
                                        ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Yeni gelişme')
                                        ->schema([
                                            DatePicker::make('date')->label('Gün ve ay')->native(false)->displayFormat('d/m/Y')->minDate('2026-01-01')->maxDate('2026-12-31')->helperText('2026 yılı içinden tarih seçin. Sayfada gün ve ay gösterilir.'),
                                            TextInput::make('period')->label('Alternatif dönem (isteğe bağlı)')->maxLength(80)->helperText('Tarih seçilmemişse gösterilir.'),
                                            TextInput::make('title')->label('Başlık')->required()->maxLength(150),
                                            Textarea::make('description')->label('Açıklama')->required()->rows(3)->maxLength(3000)->columnSpanFull(),
                                        ])->columns(2)->defaultItems(0)->maxItems(40)->reorderable()->collapsible()->columnSpanFull(),
                                    Textarea::make('review_closing')->label('2027 mesajı')->required()->rows(4)->maxLength(3000)->columnSpanFull(),
                                ])->columns(2),
                        ]),
                ])->columnSpanFull(),
        ])->statePath('data');
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->is_admin, 403);
        $data = $this->form->getState();

        if (! DatabaseSchema::hasColumn('site_settings', 'new_year_settings')) {
            Notification::make()->title('Önce yeni yıl modu veritabanı migrasyonu çalıştırılmalıdır.')->danger()->send();
            return;
        }

        $site = SiteSetting::current() ?? new SiteSetting();
        $site->id = 1;
        $site->setAttribute('new_year_settings', json_encode(array_intersect_key($data, NewYearMode::defaults()), JSON_THROW_ON_ERROR));
        $site->save();

        Notification::make()->title('Yeni yıl modu ayarları kaydedildi.')->success()->send();
    }
}
