<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Support\YearReview;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Schema as DatabaseSchema;

class YearReviewManagement extends Page
{
    protected static ?string $slug = 'year-review';
    protected static string|\UnitEnum|null $navigationGroup = 'Ayarlar';
    protected static ?string $navigationLabel = '2026 yıl özeti';
    protected static ?string $title = '2026 yıl özeti';
    protected static ?int $navigationSort = 20;
    protected string $view = 'filament.pages.year-review-management';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(YearReview::settings(SiteSetting::current()));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('2026’da yaptıklarımız')
                ->description('Herkese açık yıllık değerlendirme sayfasını (/2026-yil-ozeti) yönetin.')
                ->schema([
                    Toggle::make('review_enabled')->label('2026 değerlendirme sayfası yayında'),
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
        ])->statePath('data');
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->is_admin, 403);
        $data = $this->form->getState();

        if (! DatabaseSchema::hasColumn('site_settings', 'new_year_settings')) {
            Notification::make()->title('Önce yıl özeti veritabanı migrasyonu çalıştırılmalıdır.')->danger()->send();
            return;
        }

        $site = SiteSetting::current() ?? new SiteSetting();
        $site->id = 1;
        $site->setAttribute('new_year_settings', json_encode(array_intersect_key($data, YearReview::defaults()), JSON_THROW_ON_ERROR));
        $site->save();

        Notification::make()->title('Yıl özeti kaydedildi.')->success()->send();
    }
}
