<?php
namespace App\Filament\Pages;
use App\Support\ReactionPickerSettings;
use Filament\Forms\Components\{Repeater, TextInput, Select, Toggle};
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
class ReactionPickerManagement extends Page {
    protected static string|\UnitEnum|null $navigationGroup = 'Ayarlar';
    protected static ?string $navigationLabel = 'Tepki Sıralaması';
    protected static ?string $title = 'Tepki Sıralaması';
    protected string $view = 'filament.pages.reaction-picker-management';
    public ?array $data = [];
    protected static bool $shouldRegisterNavigation = false;
    public static function canAccess(): bool { return (bool) auth()->user()?->is_admin; }
    public function mount(): void {
        abort_unless(static::canAccess(),403);
        $this->redirect(\App\Filament\Resources\CustomReactions\CustomReactionResource::getUrl());
    }
    public function form(Schema $schema): Schema {
        return $schema->components([
            Repeater::make('groups')->label('Tepki kategorileri')
                ->schema([
                    TextInput::make('name')->label('Kategori adı')->required()->maxLength(80),
                    TextInput::make('icon')->label('Üst sekme ikonu (emoji)')->maxLength(32),
                    Toggle::make('enabled')->label('Seçicide göster')->default(true),
                    Repeater::make('items')->label('Tepkiler — normal ve PRO birlikte')
                        ->schema([
                            Select::make('token')->label('Tepki')->options(fn () => self::reactionOptions())->searchable()->required(),
                        ])->columnSpanFull()->reorderable()->defaultItems(0)->addActionLabel('Tepki ekle')
                        ->itemLabel(fn (array $state): ?string => self::reactionOptions()[$state['token'] ?? ''] ?? null),
                ])->columns(2)->reorderable()->collapsible()->itemLabel(fn (array $state): ?string => $state['name'] ?? null)->addActionLabel('Yeni kategori ekle')->defaultItems(0)->maxItems(40),
        ])->statePath('data');
    }
    private static function reactionOptions(): array {
        $options = [];
        foreach (ReactionPickerSettings::editableRows() as $row) {
            foreach ($row['items'] as $item) {
                $token = $item['token'];
                if (! str_starts_with($token,'r:')) $options[$token] = $token;
            }
        }
        foreach (ReactionPickerSettings::defaults() as $row) {
            foreach (explode(' ', $row['emojis']) as $emoji) $options[$emoji] = $emoji;
        }
        foreach (\App\Support\CustomReactions::catalog() as $token => $item) {
            $options[$token] = ($item['pro'] ? 'PRO · ' : '').$item['name'].' · '.$item['pack'];
        }
        return $options;
    }
    public function save(): void {
        abort_unless(static::canAccess(),403);
        $rows = $this->form->getState()['groups'] ?? [];
        $catalog = \App\Support\CustomReactions::catalog();
        foreach ($rows as &$row) {
            $tokens = array_values(array_unique(array_column($row['items'] ?? [], 'token')));
            foreach ($tokens as $token) {
                if (str_starts_with($token, 'r:')) {
                    if (! isset($catalog[$token]) || mb_strtolower(trim($catalog[$token]['pack']), 'UTF-8') !== mb_strtolower(trim($row['name']), 'UTF-8')) {
                        throw ValidationException::withMessages(['data.groups'=>'Özel tepkiyi kendi paketinde sırala. Paketini değiştirmek için Tepki Paketleri sayfasını kullan.']);
                    }
                } elseif (mb_strlen($token) > 32 || ! preg_match('/[\p{So}\p{Sk}\x{20E3}]/u', $token) || preg_match('/[<>\s]/u', $token)) {
                    throw ValidationException::withMessages(['data.groups'=>'Geçersiz emoji.']);
                }
            }
            $row['emojis'] = implode(' ', $tokens);
            unset($row['items']);
        }
        unset($row);
        ReactionPickerSettings::save($rows);
        Notification::make()->title('Tepki kategorileri kaydedildi.')->success()->send();
    }
    public function resetDefaults(): void {
        abort_unless(static::canAccess(),403);
        $this->form->fill(['groups'=>array_map(fn ($row) => array_merge($row, ['items'=>array_map(fn ($token)=>['token'=>$token], explode(' ', $row['emojis']))]), ReactionPickerSettings::defaults())]);
        Notification::make()->title('Varsayılanlar yüklendi. Uygulamak için Kaydet.')->success()->send();
    }
}
