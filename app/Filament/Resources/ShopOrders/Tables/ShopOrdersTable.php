<?php

namespace App\Filament\Resources\ShopOrders\Tables;

use App\Models\ShopOrder;
use App\Support\ShopOrders;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ShopOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['items', 'user']))
            ->columns([
                TextColumn::make('reference')->label('Sipariş kodu')->searchable()->copyable()->weight('bold'),
                TextColumn::make('customer_name')->label('Alıcı')->searchable()
                    ->description(fn (ShopOrder $record): ?string => $record->user?->username ? '@'.$record->user->username : null),
                TextColumn::make('item_count')->label('Ürün')->suffix(' adet'),
                TextColumn::make('total')->label('Tutar')->money('TRY', locale: 'tr'),
                TextColumn::make('status')->label('Durum')->badge()
                    ->formatStateUsing(fn (string $state): string => ShopOrder::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        ShopOrder::STATUS_AWAITING_PAYMENT => 'warning',
                        ShopOrder::STATUS_PAID => 'info',
                        ShopOrder::STATUS_SHIPPED => 'success',
                        ShopOrder::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label('Tarih')->dateTime('d.m.Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Durum')->options(ShopOrder::STATUSES),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label('Detay')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading(fn (ShopOrder $record): string => $record->reference.' · '.$record->statusLabel())
                    ->modalContent(fn (ShopOrder $record) => view('filament.shop-order-detail', ['order' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Kapat'),
                Action::make('paid')
                    ->label('Ödendi')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (ShopOrder $record): bool => $record->isAwaitingPayment())
                    ->requiresConfirmation()
                    ->modalHeading('Ödeme geldi mi?')
                    ->modalDescription(fn (ShopOrder $record): string => 'Açıklamasında '.$record->reference.' yazan '
                        .number_format((float) $record->total, 2, ',', '.').' TL havaleyi gördüysen onayla. Alıcıya bildirim gider.')
                    ->action(function (ShopOrder $record): void {
                        ShopOrders::markPaid($record);
                        Notification::make()->title('Ödendi olarak işaretlendi')->success()->send();
                    }),
                Action::make('shipped')
                    ->label('Kargoya verildi')
                    ->icon('heroicon-o-truck')
                    ->color('info')
                    ->visible(fn (ShopOrder $record): bool => $record->isPaid())
                    ->requiresConfirmation()
                    ->modalDescription('Alıcıya siparişinin kargoya verildiği bildirilir.')
                    ->action(function (ShopOrder $record): void {
                        ShopOrders::markShipped($record);
                        Notification::make()->title('Kargoya verildi')->success()->send();
                    }),
                Action::make('cancel')
                    ->label('İptal et')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (ShopOrder $record): bool => $record->isAwaitingPayment() || $record->isPaid())
                    ->schema([
                        Textarea::make('admin_note')->label('Neden (alıcıya gider)')->maxLength(500),
                    ])
                    ->modalDescription('Stok geri konur. Ödeme alındıysa iadeyi ayrıca yapmalısın.')
                    ->action(function (ShopOrder $record, array $data): void {
                        ShopOrders::cancel($record, $data['admin_note'] ?? null);
                        Notification::make()->title('Sipariş iptal edildi')->warning()->send();
                    }),
            ]);
    }
}
