<?php

namespace App\Filament\Resources\ProfileNotes;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class ProfileNoteResource extends Resource
{
    protected static ?string $model = User::class;
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $slug = 'profile-notes';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        if (!Schema::hasColumn('users', 'profile_note_is_spam')) return $query->whereRaw('1 = 0');
        return $query->where('profile_note_is_spam', true)->whereNotNull('profile_note');
    }

    public static function getModelLabel(): string { return 'Spam profil notu'; }
    public static function getPluralModelLabel(): string { return 'Spam profil notları'; }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('username')->label('Kullanıcı')->searchable(),
            TextColumn::make('profile_note')->label('Profil notu')->wrap(),
            TextColumn::make('profile_note_expires_at')->label('Bitiş tarihi')->dateTime()->sortable(),
        ])->recordActions([
            Action::make('approve')->label('Onayla')->color('success')->requiresConfirmation()
                ->action(function (User $record): void {
                    abort_unless(static::canAccess(), 403);
                    $record->forceFill(['profile_note_is_spam' => false])->save();
                    Notification::make()->title('Profil notu onaylandı.')->success()->send();
                }),
            Action::make('remove')->label('Sil')->color('danger')->requiresConfirmation()
                ->action(function (User $record): void {
                    abort_unless(static::canAccess(), 403);
                    $record->forceFill(['profile_note' => null, 'profile_note_expires_at' => null, 'profile_note_is_spam' => false])->save();
                    Notification::make()->title('Profil notu silindi.')->success()->send();
                }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListProfileNotes::route('/')];
    }
}
