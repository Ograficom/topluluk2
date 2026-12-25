<?php

namespace App\Filament\Pages;

use App\Models\ReputationSetting;
use App\Models\ReputationTransaction;
use App\Models\TaskCompletion;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ödül rozetleri (ReputationSetting::reward_badges). Koleksiyon Rozetleri sayfası gibi tablo ve pencereyle yönetilir.
 * Puanı dolu rozet o puana ulaşana kendiliğinden verilir; puanı boş olan görevle ya da buradan elle verilir.
 */
class RewardBadges extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|\UnitEnum|null $navigationGroup = 'Kullanıcı Yönetimi';

    protected static ?string $navigationLabel = 'Ödül rozetleri';

    protected static ?string $title = 'Ödül Rozetleri';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?int $navigationSort = 8;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('grantBadge')
                ->label('Rozet ver')
                ->icon('heroicon-o-gift')
                ->modalHeading('Kullanıcılara rozet ver')
                ->modalSubmitActionLabel('Rozet ver')
                ->schema([
                    Select::make('badge')->label('Rozet')->searchable()->required()
                        ->options(fn (): array => self::badges()->pluck('name', 'name')->all()),
                    self::usersSelect(),
                ])
                ->action(fn (array $data) => $this->give((string) $data['badge'], $data['users'])),
            Action::make('createBadge')
                ->label('Yeni rozet ekle')
                ->modalHeading('Yeni ödül rozeti')
                ->modalSubmitActionLabel('Ekle')
                ->schema(fn (): array => self::badgeFields())
                ->action(function (array $data): void {
                    $this->store($data);
                    Notification::make()->title('Rozet eklendi.')->success()->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (?string $search): Collection => self::badges()
                ->when(filled($search), fn (Collection $badges) => $badges->filter(
                    fn (array $badge): bool => Str::contains(Str::lower($badge['name'].' '.($badge['description'] ?? '')), Str::lower($search)),
                ))
                ->map(fn (array $badge): array => [...$badge, 'owner_count' => self::ownerCount($badge)]))
            ->searchable()
            ->paginated(false)
            ->columns([
                ImageColumn::make('image')->label('Görsel')->disk('public')->square(),
                TextColumn::make('name')->label('Ad')
                    ->description(fn (array $record): ?string => filled($record['description'] ?? null) ? Str::limit($record['description'], 70) : null),
                TextColumn::make('rule')->label('Kural')
                    ->state(fn (array $record): string => match (true) {
                        blank($record['required_points'] ?? null) => 'Görevle / elle verilir',
                        (int) $record['required_points'] === 0 => 'Herkese verilir',
                        default => number_format((int) $record['required_points'], 0, ',', '.').' puan',
                    }),
                TextColumn::make('owner_count')->label('Sahip')->numeric(),
                TextColumn::make('position')->label('Sıra'),
            ])
            ->emptyStateHeading('Henüz ödül rozeti yok')
            ->emptyStateDescription('"Yeni rozet ekle" ile ilk rozeti ekleyin.')
            ->recordActions([
                Action::make('editBadge')
                    ->label('Düzenle')
                    ->icon('heroicon-m-pencil-square')
                    ->modalHeading('Rozeti düzenle')
                    ->modalSubmitActionLabel('Kaydet')
                    ->fillForm(fn (array $record): array => $record)
                    ->schema(fn (array $record): array => self::badgeFields($record['name']))
                    ->action(function (array $record, array $data): void {
                        $this->store($data, $record['__key']);
                        Notification::make()->title('Rozet kaydedildi.')->success()->send();
                    }),
                ActionGroup::make([
                    Action::make('giveBadge')
                        ->label('Üyeye ver')
                        ->icon('heroicon-o-gift')
                        ->modalHeading(fn (array $record): string => $record['name'].' rozetini ver')
                        ->modalSubmitActionLabel('Rozet ver')
                        ->schema([self::usersSelect()])
                        ->action(fn (array $record, array $data) => $this->give($record['name'], $data['users'])),
                    Action::make('revokeBadge')
                        ->label('Geri al')
                        ->icon('heroicon-o-arrow-uturn-left')
                        ->color('gray')
                        ->modalHeading(fn (array $record): string => $record['name'].' rozetini geri al')
                        ->modalDescription('Yalnızca elle verilen rozetler geri alınır. Puanla veya görevle kazananlarda rozet kalır.')
                        ->modalSubmitActionLabel('Geri al')
                        ->schema(fn (array $record): array => [
                            self::usersSelect(self::manualGrants($record['name'])->pluck('user_id')->all()),
                        ])
                        ->action(function (array $record, array $data): void {
                            $removed = self::manualGrants($record['name'])->whereIn('user_id', $data['users'])->delete();
                            $this->flushCachedTableRecords();
                            Notification::make()->title($removed.' üyeden geri alındı.')->success()->send();
                        }),
                    Action::make('deleteBadge')
                        ->label('Sil')
                        ->icon('heroicon-m-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Rozeti sil')
                        ->modalDescription('Rozet listeden silinir ve artık puanla veya görevle verilmez. Daha önce görevle ya da elle alan üyelerin profilinde kalır.')
                        ->modalSubmitActionLabel('Sil')
                        ->action(function (array $record): void {
                            $this->remove($record['__key']);
                            Notification::make()->title('Rozet silindi.')->success()->send();
                        }),
                ]),
            ]);
    }

    /** @return array<int, mixed> */
    private static function badgeFields(?string $currentName = null): array
    {
        return [
            TextInput::make('name')->label('Rozet adı')->required()->maxLength(80)
                // Görevler ve kazanılan rozetler rozeti adıyla tanır; aynı ad iki rozette olamaz.
                ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($currentName): void {
                    if ($value !== $currentName && self::badges()->contains('name', $value)) {
                        $fail('Bu adda bir rozet zaten var.');
                    }
                }),
            TextInput::make('required_points')->label('Gerekli puan (isteğe bağlı)')->numeric()->integer()->minValue(0)
                ->helperText('Boş bırakılırsa yalnızca görevle veya elle verilir. 0 yazılırsa herkese verilir.'),
            FileUpload::make('image')->label('Rozet görseli')->disk('public')->directory('reputation-badges')->visibility('public')
                ->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->imageEditor()->maxSize(2048)
                ->helperText('PNG, JPG veya WEBP, en fazla 2 MB.'),
            Textarea::make('description')->label('Açıklama')->rows(2)->maxLength(250),
            TextInput::make('icon')->label('İkon adı (Lucide)')->placeholder('trophy')->maxLength(60)
                ->helperText('Yalnızca görsel yoksa kullanılır.'),
            TextInput::make('position')->label('Sıra')->numeric()->integer()->minValue(1)->required()
                ->default(fn (): int => self::badges()->count() + 1)->helperText('Küçük numara önce gelir.'),
        ];
    }

    /** @param  array<int, int>|null  $only  yalnızca bu üyeler seçilebilir */
    private static function usersSelect(?array $only = null): Select
    {
        return Select::make('users')->label('Üyeler')->multiple()->searchable()->required()
            ->getSearchResultsUsing(fn (string $search): array => User::query()
                ->when($only !== null, fn ($query) => $query->whereIn('id', $only))
                ->where(fn ($query) => $query->where('username', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%'))
                ->limit(50)->pluck('username', 'id')->all())
            ->getOptionLabelsUsing(fn (array $values): array => User::query()->whereIn('id', $values)->pluck('username', 'id')->all());
    }

    /** Kayıtlı rozetler; anahtar addan türetilir, sıra 1'den başlar. */
    private static function badges(): Collection
    {
        return self::keyed(ReputationSetting::current()->reward_badges ?? []);
    }

    private static function keyed(array $badges): Collection
    {
        $seen = [];

        return collect($badges)->filter(fn ($badge): bool => is_array($badge))->values()
            ->mapWithKeys(function (array $badge, int $index) use (&$seen): array {
                $badge['name'] = (string) ($badge['name'] ?? '');
                $seen[$badge['name']] = ($seen[$badge['name']] ?? 0) + 1;
                $key = md5($badge['name'].'|'.$seen[$badge['name']]);

                return [$key => [...$badge, '__key' => $key, 'position' => $index + 1]];
            });
    }

    private static function ownerCount(array $badge): int
    {
        $points = $badge['required_points'] ?? null;
        if (filled($points) && (int) $points === 0) {
            return User::query()->count();
        }

        return User::query()
            ->where(fn ($query) => $query
                ->whereIn('id', TaskCompletion::query()->where('badge->name', $badge['name'])->select('user_id'))
                ->when(filled($points), fn ($query) => $query->orWhere(fn ($query) => $query
                    ->whereIn('id', ReputationTransaction::query()->select('user_id')->groupBy('user_id')->havingRaw('sum(points) >= ?', [(int) $points]))
                    ->when(ReputationSetting::current()->exclude_company_accounts, fn ($query) => $query->where('is_company', false)))))
            ->count();
    }

    private static function manualGrants(string $name)
    {
        return TaskCompletion::query()->where('task_key', 'like', TaskCompletion::MANUAL_BADGE_PREFIX.'%')->where('badge->name', $name);
    }

    private function give(string $name, array $userIds): void
    {
        abort_unless(self::canAccess(), 403);
        $badge = self::badges()->firstWhere('name', $name);
        if (! $badge) {
            Notification::make()->title('Rozet bulunamadı.')->danger()->send();

            return;
        }

        $users = User::query()->whereIn('id', $userIds)->get();
        $given = $users->filter(function (User $user) use ($badge): bool {
            if ($user->taskCompletions()->where('badge->name', $badge['name'])->exists()) {
                return false;
            }
            $user->taskCompletions()->create([
                'task_key' => TaskCompletion::MANUAL_BADGE_PREFIX.Str::uuid(),
                'task_name' => $badge['name'],
                'reward_points' => 0,
                'badge' => self::clean($badge),
                'completed_at' => now(),
            ]);

            return true;
        })->count();

        $this->flushCachedTableRecords();
        Notification::make()->title($given.' üyeye rozet verildi.')
            ->body($given < $users->count() ? ($users->count() - $given).' üye bu rozete zaten sahip.' : null)
            ->success()->send();
    }

    /** Tabloda kullanılan yardımcı alanlar kayda yazılmaz. */
    private static function clean(array $badge): array
    {
        return collect($badge)->except(['__key', 'position', 'owner_count'])->all();
    }

    private function store(array $data, ?string $key = null): void
    {
        abort_unless(self::canAccess(), 403);
        DB::transaction(function () use ($data, $key): void {
            $settings = ReputationSetting::query()->whereKey(ReputationSetting::current()->id)->lockForUpdate()->firstOrFail();
            $badges = self::keyed($settings->reward_badges ?? []);
            $old = $key === null ? null : $badges->get($key);
            abort_if($key !== null && $old === null, 404);

            $badge = [...self::clean($old ?? []), ...self::clean($data)];
            $badge['required_points'] = filled($badge['required_points'] ?? null) ? (int) $badge['required_points'] : null;

            $list = $badges->except($key === null ? [] : [$key])->map(fn (array $item): array => self::clean($item))->values()->all();
            array_splice($list, max(0, (int) $data['position'] - 1), 0, [$badge]);
            $changes = ['reward_badges' => $list];

            if ($old) {
                // Ad değişince görevlerdeki seçim, bilgiler değişince de rozeti almış üyelerdeki kopya güncellenir.
                $changes['tasks'] = collect($settings->tasks ?? [])->map(function (array $task) use ($old, $badge): array {
                    if (($task['reward_badge'] ?? null) === $old['name']) {
                        $task['reward_badge'] = $badge['name'];
                    }

                    return $task;
                })->all();
                TaskCompletion::query()->where('badge->name', $old['name'])->eachById(
                    fn (TaskCompletion $completion) => $completion->update(['badge' => $badge]),
                );
            }

            $settings->update($changes);
        });
        $this->flushCachedTableRecords();
    }

    private function remove(string $key): void
    {
        abort_unless(self::canAccess(), 403);
        DB::transaction(function () use ($key): void {
            $settings = ReputationSetting::query()->whereKey(ReputationSetting::current()->id)->lockForUpdate()->firstOrFail();
            $settings->update(['reward_badges' => self::keyed($settings->reward_badges ?? [])->except([$key])
                ->map(fn (array $item): array => self::clean($item))->values()->all()]);
        });
        $this->flushCachedTableRecords();
    }
}
