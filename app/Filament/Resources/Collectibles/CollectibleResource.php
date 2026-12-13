<?php

namespace App\Filament\Resources\Collectibles;

use App\Filament\Resources\Collectibles\Pages\ManageCollectibles;
use App\Models\Collectible;
use App\Models\User;
use App\Models\UserCollectible;
use App\Services\CollectibleService;
use App\Support\SvgSanitizer;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Koleksiyon rozetleri (sitede /koleksiyon). Yıl, seri ve ayın yazarı/yorumcusu rozetleri kendiliğinden verilir
 * (her gece ve üye siteye girdiğinde); "Yönetici verir" türündekiler buradan elle verilir.
 */
class CollectibleResource extends Resource
{
    protected static ?string $model = Collectible::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Kullanıcı Yönetimi';

    protected static ?string $navigationLabel = 'Koleksiyon';

    protected static ?string $modelLabel = 'koleksiyon rozeti';

    protected static ?string $pluralModelLabel = 'koleksiyon rozetleri';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 9;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Rozet adı')->required()->maxLength(80),
            Select::make('rule')->label('Nasıl kazanılır')->options(Collectible::RULES)->required()->default('manual')->live()
                ->helperText(fn (Get $get): ?string => $get('rule') === 'category_streak'
                    ? 'Aynı kategoride art arda 10 herkese açık, özgün içerik yayınlayan üyeye otomatik verilir. Kategori değişirse seri yeniden başlar.' : null),
            TextInput::make('threshold')
                ->label(fn (Get $get): string => match ($get('rule')) {
                    'years' => 'Kaç yıl üye',
                    'streak' => 'Kaç gün üst üste giriş',
                    'posts_count' => 'Kaç yazı (1 = ilk yazı)',
                    'followers_count' => 'Kaç takipçi',
                    'top_authors', 'top_commenters' => 'Sıra sınırı',
                    default => 'Eşik',
                })
                ->helperText(fn (Get $get): ?string => in_array($get('rule'), Collectible::MONTHLY_RULES, true)
                    ? 'Her ay sonunda bu sıraya kadar olanlar alır; 1 ayın birincisidir. Her üye ayda sırasına uyan tek rozeti alır (1, 10 ve 20 varsa 2-10. sıradakiler 10\'u alır).'
                    : null)
                ->numeric()->minValue(1)->maxValue(fn (Get $get): int => in_array($get('rule'), Collectible::MONTHLY_RULES, true) ? 100 : 3650)
                ->required(fn (Get $get): bool => ! in_array($get('rule'), ['manual', 'category_streak'], true))
                ->visible(fn (Get $get): bool => ! in_array($get('rule'), ['manual', 'category_streak'], true)),
            FileUpload::make('image')->label('Rozet görseli')->disk('public')->directory('koleksiyon')->visibility('public')
                ->acceptedFileTypes(['image/png', 'image/webp', 'image/svg+xml'])->maxSize(5120)
                ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file, FileUpload $component): string => self::storeBadgeImage($file, $component->getStatePath()))
                ->helperText('Arka planı şeffaf PNG, WEBP veya SVG, en fazla 5 MB. Rozetin 3D hali görselin kenarından kendiliğinden oluşur.'),
            Textarea::make('description')->label('Açıklama')->rows(2)->maxLength(250)->columnSpanFull()
                ->helperText('Rozete basınca 3D görünümün altında yazar, örneğin nasıl kazanıldığı.'),
            TextInput::make('sort_order')->label('Sıra')->numeric()->minValue(0)->default(0)->required()->helperText('Küçük numara önce gelir.'),
            Toggle::make('is_active')->label('Yayında')->default(true)->helperText('Kapalıysa sayfada görünmez ve yeni üyelere verilmez; kazananlarda kalır.'),
        ]);
    }

    private static function storeBadgeImage(TemporaryUploadedFile $file, string $statePath): string
    {
        $extension = match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            default => null,
        };

        if ($extension === null || $file->getSize() > 5 * 1024 * 1024) {
            throw ValidationException::withMessages([$statePath => 'En fazla 5 MB boyutunda PNG, WEBP veya SVG yükleyin.']);
        }

        $contents = $file->get();

        if ($extension === 'svg') {
            try {
                $contents = app(SvgSanitizer::class)->sanitize($contents, 5 * 1024 * 1024);
            } catch (\InvalidArgumentException) {
                throw ValidationException::withMessages([$statePath => 'SVG dosyası geçersiz veya güvenli biçimde işlenemedi.']);
            }
        }

        $path = 'koleksiyon/'.Str::uuid().'.'.$extension;

        if (! Storage::disk('public')->put($path, $contents, ['visibility' => 'public'])) {
            throw ValidationException::withMessages([$statePath => 'Rozet görseli kaydedilemedi.']);
        }

        return $path;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'owners as owner_count' => fn (Builder $owners) => $owners->select(DB::raw('count(distinct user_id)')),
            ]))
            ->columns([
                ImageColumn::make('image')->disk('public')->label('Görsel')->square(),
                TextColumn::make('name')->label('Ad')->searchable()->description(fn (Collectible $record): ?string => $record->description ? str($record->description)->limit(70)->toString() : null),
                TextColumn::make('rule')->label('Kural')->formatStateUsing(fn (Collectible $record): string => $record->ruleSummary()),
                TextColumn::make('owner_count')->label('Sahip')->numeric()->sortable(),
                ToggleColumn::make('is_active')->label('Yayında'),
                TextColumn::make('sort_order')->label('Sıra')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('give')
                        ->label('Üyeye ver')
                        ->icon('heroicon-o-gift')
                        ->modalHeading(fn (Collectible $record): string => $record->name.' rozetini ver')
                        ->schema([
                            Select::make('users')->label('Üyeler')->multiple()->searchable()->required()
                                ->getSearchResultsUsing(fn (string $search): array => User::query()->where('username', 'like', '%'.$search.'%')->limit(30)->pluck('username', 'id')->all())
                                ->getOptionLabelsUsing(fn (array $values): array => User::query()->whereIn('id', $values)->pluck('username', 'id')->all()),
                        ])
                        ->action(function (Collectible $record, array $data): void {
                            $service = app(CollectibleService::class);
                            $given = User::query()->whereIn('id', $data['users'] ?? [])->get()
                                ->filter(fn (User $user): bool => $service->give($user, $record))->count();
                            Notification::make()->title($given.' üyeye verildi.')->success()->send();
                        }),
                    Action::make('revoke')
                        ->label('Geri al')
                        ->icon('heroicon-o-arrow-uturn-left')
                        ->color('gray')
                        ->modalHeading(fn (Collectible $record): string => $record->name.' rozetini geri al')
                        ->modalDescription('Seçilen üyelerden bu rozet bütün aylarıyla silinir. Kendiliğinden verilen rozetler (yıl, seri) koşulu sürdükçe üye siteye girince yeniden verilir; kalıcı olarak kapatmak için rozeti yayından kaldırın.')
                        ->schema([
                            Select::make('users')->label('Üyeler')->multiple()->searchable()->required()
                                ->getSearchResultsUsing(fn (string $search, Collectible $record): array => User::query()
                                    ->whereIn('id', UserCollectible::query()->where('collectible_id', $record->id)->select('user_id'))
                                    ->where('username', 'like', '%'.$search.'%')->limit(30)->pluck('username', 'id')->all())
                                ->getOptionLabelsUsing(fn (array $values): array => User::query()->whereIn('id', $values)->pluck('username', 'id')->all()),
                        ])
                        ->action(function (Collectible $record, array $data): void {
                            $removed = UserCollectible::query()->where('collectible_id', $record->id)->whereIn('user_id', $data['users'] ?? [])->delete();
                            Notification::make()->title($removed.' kayıt silindi.')->success()->send();
                        }),
                    DeleteAction::make()->label('Sil')->requiresConfirmation()
                        ->modalHeading('Rozeti sil')
                        ->modalDescription('Rozet ve onu kazanan üyelerin kayıtları kalıcı olarak silinir. Yalnızca gizlemek istiyorsan Yayında seçeneğini kapat.')
                        ->modalSubmitActionLabel('Sil'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCollectibles::route('/')];
    }
}
