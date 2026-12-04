<?php

namespace App\Filament\Resources\Collectibles\Pages;

use App\Filament\Resources\Collectibles\CollectibleResource;
use App\Services\CollectibleService;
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
