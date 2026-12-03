<?php

namespace App\Filament\Resources\ProSubscriptions;

use App\Filament\Resources\ProSubscriptions\Pages\ListProSubscriptions;
use App\Filament\Resources\ProSubscriptions\Tables\ProSubscriptionsTable;
use App\Models\ProSubscription;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Pro abonelik talepleri (yeni ayarlar bölümü, 2026-12-03). Kullanıcı Ayarlar > Pro abonelik'ten plan seçer ve bir ödeme
 * kodu alır; havale gelince yönetici burada "Onayla"ya basar, kullanıcının Pro süresi başlar ya da uzar.
 */
class ProSubscriptionResource extends Resource
{
    protected static ?string $model = ProSubscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string|\UnitEnum|null $navigationGroup = 'Kullanıcı Yönetimi';

    protected static ?int $navigationSort = 20;

    public static function table(Table $table): Table
    {
        return ProSubscriptionsTable::configure($table);
    }

    public static function getNavigationLabel(): string
    {
        return 'Pro abonelikler';
    }

    public static function getModelLabel(): string
    {
        return 'Pro talebi';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Pro abonelikler';
    }

    public static function getNavigationBadge(): ?string
    {
        return rescue(function (): ?string {
            $count = static::getModel()::query()->where('status', ProSubscription::STATUS_PENDING)->count();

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
            'index' => ListProSubscriptions::route('/'),
        ];
    }
}
