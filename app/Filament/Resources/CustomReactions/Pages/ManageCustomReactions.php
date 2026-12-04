<?php
namespace App\Filament\Resources\CustomReactions\Pages;
use App\Filament\Resources\CustomReactions\CustomReactionResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use App\Models\CustomReaction;
use Illuminate\Database\Eloquent\Builder;
class ManageCustomReactions extends ManageRecords {
    protected static string $resource = CustomReactionResource::class;
    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make('Tümü')];
        $packs = CustomReaction::query()->selectRaw('pack, COUNT(*) as total')->groupBy('pack')->orderBy('pack')->get();
        foreach ($packs as $pack) {
            $name = $pack->pack;
            $tabs['pack_'.sha1((string) $name)] = Tab::make(filled($name) ? $name : 'Kategorisiz')
                ->badge((int) $pack->total)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('pack', $name));
        }
        return $tabs;
    }
    protected function getHeaderActions(): array { return [CreateAction::make()->label('Yeni tepki ekle')]; }
}
