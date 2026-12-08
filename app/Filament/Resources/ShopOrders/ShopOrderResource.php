<?php

namespace App\Filament\Resources\ShopOrders;

use App\Filament\Resources\ShopOrders\Pages\ListShopOrders;
use App\Filament\Resources\ShopOrders\Tables\ShopOrdersTable;
use App\Models\ShopOrder;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Shop siparişleri. Alıcı havale/EFT açıklamasına sipariş kodunu yazar; yönetici ödemeyi görünce "Ödendi", gönderince
 * "Kargoya verildi" der ya da iptal eder (stok geri konur). Her değişiklikte alıcıya bildirim gider.
 */
class ShopOrderResource extends Resource
{
    protected static ?string $model = ShopOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?int $navigationSort = 13;

    public static function table(Table $table): Table
    {
        return ShopOrdersTable::configure($table);
    }

    public static function getNavigationLabel(): string
    {
        return 'Shop siparişleri';
    }

    public static function getModelLabel(): string
    {
        return 'Sipariş';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Shop siparişleri';
    }

    public static function getNavigationBadge(): ?string
    {
        return rescue(function (): ?string {
            $count = static::getModel()::query()->where('status', ShopOrder::STATUS_AWAITING_PAYMENT)->count();

            return $count > 0 ? (string) $count : null;
        }, null, false);
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopOrders::route('/'),
        ];
    }
}
