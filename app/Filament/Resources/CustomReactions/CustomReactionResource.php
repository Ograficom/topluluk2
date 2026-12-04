<?php
namespace App\Filament\Resources\CustomReactions;
use App\Models\CustomReaction;
use App\Filament\Resources\CustomReactions\Pages\ManageCustomReactions;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Filament\Forms\Components\{TextInput,FileUpload,Toggle,Select};
use Filament\Tables\Columns\{TextColumn,ImageColumn,IconColumn};
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
class CustomReactionResource extends Resource {
    protected static ?string $model = CustomReaction::class;
    protected static string|\UnitEnum|null $navigationGroup = 'Ayarlar';
    protected static ?string $navigationLabel = 'Tepkiler';
    protected static ?string $modelLabel = 'tepki';
    protected static ?string $pluralModelLabel = 'tepkiler';
    public static function canAccess(): bool { return (bool) auth()->user()?->is_admin; }
    public static function form(Schema $schema): Schema {
        return $schema->components([
            TextInput::make('name')->label('Tepki adı')->required()->maxLength(80),
            Select::make('pack')->label('Kategori / paket')->options(fn () => collect(\App\Support\ReactionPickerSettings::editableRows())->pluck('name','name')->all())->searchable()->required()->createOptionForm([TextInput::make('name')->label('Yeni kategori adı')->required()->maxLength(80)])->createOptionUsing(fn (array $data) => trim($data['name'])),
            FileUpload::make('image_path')->label('GIF / PNG / WebP / JPEG')->disk('public')->directory('reaction-packs')->visibility('public')->acceptedFileTypes(['image/gif','image/png','image/webp','image/jpeg'])->maxSize(5120)->requiredWithout('symbol'),
            TextInput::make('symbol')->label('Emoji (görsel yoksa)')->maxLength(32)->requiredWithout('image_path'),
            Toggle::make('is_pro')->label('Yalnızca PRO üyeleri')->default(false),
            Toggle::make('is_active')->label('Yayında')->default(true),
            TextInput::make('sort_order')->label('Sıra')->helperText('Kategori içindeki konum. Küçük numara önce gelir.')->numeric()->minValue(0)->default(0)->required(),
        ]);
    }
    public static function table(Table $table): Table {
        return $table->columns([
            TextColumn::make('id')->label('ID')->sortable()->searchable(),
            ImageColumn::make('image_path')->disk('public')->label('Görsel'),
            TextColumn::make('symbol')->label('Emoji'),
            TextColumn::make('name')->label('Ad')->searchable(),
            TextColumn::make('pack')->label('Paket')->searchable(),
            IconColumn::make('is_pro')->boolean()->label('PRO'),
            IconColumn::make('is_active')->boolean()->label('Yayında'),
            TextColumn::make('sort_order')->label('Sıra')->sortable(),
        ])->defaultSort('id')->recordActions([
            EditAction::make(),
            DeleteAction::make()->label('Sil')->requiresConfirmation()->modalHeading('Tepkiyi sil')->modalDescription('Bu tepki kalıcı olarak silinecek. Daha önce kullanılmış tepkilerin görseli artık gösterilemeyebilir. Yalnızca gizlemek istiyorsan Yayında seçeneğini kapat.')->modalSubmitActionLabel('Sil'),
        ]);
    }
    public static function getPages(): array { return ['index'=>ManageCustomReactions::route('/')]; }
}
