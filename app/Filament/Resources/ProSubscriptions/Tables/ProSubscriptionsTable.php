<?php

namespace App\Filament\Resources\ProSubscriptions\Tables;

use App\Models\ProSubscription;
use App\Services\UserNotificationService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Throwable;

class ProSubscriptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')->label('Ödeme kodu')->searchable()->copyable()->weight('bold'),
                TextColumn::make('user.name')->label('Kullanıcı')->searchable()
                    ->description(fn (ProSubscription $record): ?string => $record->user?->username ? '@'.$record->user->username : null),
                TextColumn::make('payer_name')->label('Gönderen')->placeholder('—')->searchable(),
                TextColumn::make('plan')->label('Plan')->formatStateUsing(fn (string $state): string => ProSubscription::PLANS[$state] ?? $state),
                TextColumn::make('amount')->label('Tutar')->money('TRY', locale: 'tr'),
                TextColumn::make('status')->label('Durum')->badge()
                    ->formatStateUsing(fn (string $state): string => ProSubscription::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        ProSubscription::STATUS_PENDING => 'warning',
                        ProSubscription::STATUS_ACTIVE => 'success',
                        ProSubscription::STATUS_REJECTED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('ends_at')->label('Bitiş')->dateTime('d.m.Y')->placeholder('—')->sortable(),
                TextColumn::make('created_at')->label('Talep')->dateTime('d.m.Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Durum')->options(ProSubscription::STATUSES),
                SelectFilter::make('plan')->label('Plan')->options(ProSubscription::PLANS),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Onayla')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (ProSubscription $record): bool => $record->isPending())
                    ->requiresConfirmation()
                    ->modalHeading('Ödeme geldi mi?')
                    ->modalDescription(fn (ProSubscription $record): string => 'Açıklamasında '.$record->reference.' yazan '
                        .number_format((float) $record->amount, 2, ',', '.').' TL havaleyi gördüysen onayla. Kullanıcının Pro süresi başlar.')
                    ->action(function (ProSubscription $record): void {
                        $record->approve(auth()->user());
                        self::notifyUser($record, 'Pro aboneliğin başladı', 'Ödemen onaylandı. Pro '.$record->ends_at?->format('d.m.Y').' tarihine kadar açık.');
                        Notification::make()->title('Pro başladı')->body($record->user?->name.' '.$record->ends_at?->format('d.m.Y').' tarihine kadar Pro.')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reddet')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (ProSubscription $record): bool => $record->isPending())
                    ->schema([
                        Textarea::make('admin_note')->label('Neden (kullanıcıya gider)')->maxLength(500),
                    ])
                    ->action(function (ProSubscription $record, array $data): void {
                        $record->reject($data['admin_note'] ?? null);
                        self::notifyUser($record, 'Pro talebin onaylanmadı', $data['admin_note'] ?: 'Ödemen bulunamadı. Bir yanlışlık varsa destek ekibine yazabilirsin.');
                        Notification::make()->title('Talep reddedildi')->warning()->send();
                    }),
            ]);
    }

    /** Kullanıcıya sitenin kendi bildirimiyle haber verir; bildirim gönderilemezse onay yine geçerlidir. */
    private static function notifyUser(ProSubscription $record, string $title, string $body): void
    {
        if (! $record->user) {
            return;
        }

        try {
            UserNotificationService::send($record->user, 'announcements', $title, $body, route('settings.section', 'pro'));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
