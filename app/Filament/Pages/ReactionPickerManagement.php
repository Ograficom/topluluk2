<?php
namespace App\Filament\Pages;
use App\Support\ReactionPickerSettings;
use Filament\Forms\Components\{Repeater, TextInput, Textarea, Toggle};
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
class ReactionPickerManagement extends Page {
    protected static string|\UnitEnum|null $navigationGroup = 'Ayarlar';
    protected static ?string $navigationLabel = 'Standart Tepkiler';
    protected static ?string $title = 'Standart Tepkiler';
    protected string $view = 'filament.pages.reaction-picker-management';
    public ?array $data = [];
    public static function canAccess(): bool { return (bool) auth()->user()?->is_admin; }
    public function mount(): void {
        abort_unless(static::canAccess(),403);
        $this->form->fill(['groups'=>ReactionPickerSettings::rows()]);
    }
    public function form(Schema $schema): Schema {
        return $schema->components([
            Repeater::make('groups')->label('Tepki kategorileri')
                ->schema([
                    TextInput::make('name')->label('Kategori adı')->required()->maxLength(80),
                    TextInput::make('icon')->label('Üst sekme ikonu (emoji)')->maxLength(32),
                    Toggle::make('enabled')->label('Seçicide göster')->default(true),
                    Textarea::make('emojis')->label('Emojiler')->helperText('Emojileri boşlukla ayır. Silebilirsin, değiştirebilirsin veya yeni emoji ekleyebilirsin.')->rows(3)->maxLength(4000),
                ])->columns(2)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['name'] ?? null)->addActionLabel('Yeni kategori ekle')->defaultItems(0)->maxItems(40),
        ])->statePath('data');
    }
    public function save(): void {
        abort_unless(static::canAccess(),403);
        $rows = $this->form->getState()['groups'] ?? [];
        foreach ($rows as $row) {
            $items = preg_split('/\s+/u', trim($row['emojis'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach (array_merge($items, array_filter([$row['icon'] ?? null])) as $emoji) {
                if (mb_strlen($emoji) > 32 || str_starts_with($emoji, 'r:') || ! preg_match('/[\p{So}\p{Sk}\x{20E3}]/u', $emoji) || preg_match('/[<>]/u',$emoji)) {
                    throw ValidationException::withMessages(['data.groups'=>'Yalnızca geçerli emoji simgeleri gir.']);
                }
            }
        }
        ReactionPickerSettings::save($rows);
        Notification::make()->title('Tepki kategorileri kaydedildi.')->success()->send();
    }
    public function resetDefaults(): void {
        abort_unless(static::canAccess(),403);
        $this->form->fill(['groups'=>ReactionPickerSettings::defaults()]);
        Notification::make()->title('Varsayılanlar yüklendi. Uygulamak için Kaydet.')->success()->send();
    }
}
