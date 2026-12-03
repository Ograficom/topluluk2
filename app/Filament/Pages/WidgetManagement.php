<?php
namespace App\Filament\Pages;
use App\Models\SiteSetting;
use App\Support\SidebarWidgets;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
class WidgetManagement extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Ayarlar';
    protected static ?string $navigationLabel = 'Widget Yönetimi';
    protected static ?string $title = 'Widget Yönetimi';
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;
    protected string $view = 'filament.pages.widget-management';
    public ?array $data = [];
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }
    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->form->fill(SidebarWidgets::states(SiteSetting::current()));
    }
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Sağ sütun widgetleri')
                ->description('Kapatılan kutular eski ve yeni site tasarımında gösterilmez.')
                ->schema(array_map(fn ($key, $label) => Toggle::make($key)->label($label)->default(true), array_keys(SidebarWidgets::LABELS), array_values(SidebarWidgets::LABELS))),
        ])->statePath('data');
    }
    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        $settings = SiteSetting::current() ?? new SiteSetting;
        $settings->id = 1;
        $states = [];
        foreach (SidebarWidgets::LABELS as $key => $label) {
            $states[$key] = (bool) ($data[$key] ?? true);
        }
        $settings->sidebar_widgets = json_encode($states);
        $settings->save();
        Notification::make()->title('Widget ayarları kaydedildi.')->success()->send();
    }
}
