<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\AccountDeletionRequest;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getFormActions(): array
    {
        return [
            ...parent::getFormActions(),
            Action::make('deleteUser')
                ->button()
                ->label('Kullanıcıyı sil')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->visible(fn (): bool => $this->canDeleteUser($this->getRecord()))
                ->requiresConfirmation()
                ->modalHeading('Kullanıcı silinsin mi?')
                ->modalDescription('Hesap hemen kapatılacak ve kullanıcı giriş yapamayacak. Kalıcı silme veya geri açma işlemini Hesap Silme Talepleri bölümünden yapabilirsiniz.')
                ->modalSubmitActionLabel('Kullanıcıyı sil')
                ->action(function (): void {
                    DB::transaction(function (): void {
                        $user = User::query()->lockForUpdate()->findOrFail($this->getRecord()->getKey());
                        abort_unless($this->canDeleteUser($user), 403);

                        AccountDeletionRequest::create([
                            'user_id' => $user->id,
                            'user_name' => $user->displayName(),
                            'username' => $user->username,
                            'email' => $user->email,
                            'status' => 'pending',
                            'requested_at' => now(),
                            'admin_note' => 'Yönetici tarafından kullanıcı düzenleme ekranından kapatıldı.',
                        ]);

                        $user->delete();
                    });

                    Notification::make()
                        ->title('Kullanıcı hesabı kapatıldı')
                        ->success()
                        ->send();

                    $this->redirect(UserResource::getUrl('index'));
                }),
        ];
    }

    private function canDeleteUser(User $user): bool
    {
        return (bool) auth()->user()?->is_admin
            && ! $user->is(auth()->user())
            && ! $user->is_admin
            && ! $user->trashed();
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->getRecord()->is(auth()->user())) {
            $data['is_admin'] = true;
        }

        return $data;
    }
}
