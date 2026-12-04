<?php
namespace App\Filament\Resources\CustomReactions\Pages;
use App\Filament\Resources\CustomReactions\CustomReactionResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Actions\CreateAction;
class ManageCustomReactions extends ManageRecords {
    protected static string $resource = CustomReactionResource::class;
    protected function getHeaderActions(): array { return [CreateAction::make()->label('Yeni tepki ekle')]; }
}
