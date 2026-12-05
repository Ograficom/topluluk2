<?php

namespace App\Filament\Resources\Collectibles\Pages;

use App\Filament\Resources\Collectibles\CollectibleResource;
use App\Services\CollectibleService;
use App\Models\Collectible;
use App\Models\User;
use Filament\Forms\Components\Select;
use Illuminate\Validation\ValidationException;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageCollectibles extends ManageRecords
{
    protected static string $resource = CollectibleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('grantManualBadge')
                ->label('Rozet ver')
                ->icon('heroicon-o-gift')
                ->color('primary')
                ->modalHeading('Kullanıcılara rozet ver')
                ->modalDescription('Yönetici tarafından verilen yayındaki bir rozeti ve alacak kullanıcıları seçin.')
                ->modalSubmitActionLabel('Rozet ver')
                ->schema([
                    Select::make('collectible_id')
                        ->label('Rozet')
                        ->options(fn (): array => Collectible::query()->active()->where('rule', 'manual')->ordered()->pluck('name', 'id')->all())
                        ->searchable()
                        ->required(),
                    Select::make('users')
                        ->label('Kullanıcılar')
                        ->multiple()
                        ->searchable()
                        ->required()
                        ->getSearchResultsUsing(fn (string $search): array => User::query()
                            ->where(fn ($query) => $query->where('username', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%'))
                            ->limit(50)->pluck('username', 'id')->all())
                        ->getOptionLabelsUsing(fn (array $values): array => User::query()->whereIn('id', $values)->pluck('username', 'id')->all()),
                ])
                ->action(function (array $data): void {
                    abort_unless(auth()->user()?->is_admin, 403);
                    $badge = Collectible::query()->active()->where('rule', 'manual')->find($data['collectible_id'] ?? null);
                    if (! $badge) {
                        throw ValidationException::withMessages(['collectible_id' => 'Yayındaki bir yönetici rozeti seçin.']);
                    }
                    $users = User::query()->whereIn('id', $data['users'] ?? [])->get();
                    if ($users->isEmpty()) {
                        throw ValidationException::withMessages(['users' => 'En az bir geçerli kullanıcı seçin.']);
                    }
                    $service = app(CollectibleService::class);
                    $given = $users->filter(fn (User $user): bool => $service->give($user, $badge))->count();
                    Notification::make()
                        ->title($given.' kullanıcıya rozet verildi.')
                        ->body(($users->count() - $given).' kullanıcı bu rozete zaten sahip.')
                        ->success()
                        ->send();
                }),
            Action::make('distribute')
                ->label('Şimdi dağıt')
                ->icon('heroicon-o-sparkles')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Rozetler şimdi dağıtılsın mı?')
                ->modalDescription('Her gece kendiliğinden yapılan dağıtım: geçen ayın yazar ve yorumcu rozetleri (verilmediyse), yıl rozetleri ve dün girenlerin serileri.')
                ->action(function (): void {
                    $result = app(CollectibleService::class)->distribute();
                    Notification::make()
                        ->title($result['month'].' sıralamasından '.$result['monthly'].', yıllar ve serilerden '.$result['other'].' rozet verildi.')
                        ->success()
                        ->send();
                }),
            CreateAction::make()->label('Yeni rozet ekle'),
        ];
    }
}
