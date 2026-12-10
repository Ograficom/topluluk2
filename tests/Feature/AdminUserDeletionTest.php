<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUserDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_close_a_member_account_from_the_edit_page(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create(['is_admin' => false]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->get('/admin/users/'.$member->getRouteKey().'/edit')
            ->assertOk()
            ->assertSee('Kullanıcıyı sil');

        Livewire::test(EditUser::class, ['record' => $member->getRouteKey()])
            ->assertSee('Kullanıcıyı sil')
            ->assertActionVisible(TestAction::make('deleteUser')->schemaComponent('form-actions', schema: 'content'))
            ->callAction(TestAction::make('deleteUser')->schemaComponent('form-actions', schema: 'content'));

        $this->assertSoftDeleted($member);
        $this->assertDatabaseHas('account_deletion_requests', [
            'user_id' => $member->id,
            'status' => 'pending',
        ]);
    }

    public function test_administrator_accounts_are_protected(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $other = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        foreach ([$admin, $other] as $protected) {
            Livewire::test(EditUser::class, ['record' => $protected->getRouteKey()])
                ->assertDontSee('Kullanıcıyı sil');
            $this->assertFalse($protected->fresh()->trashed());
        }

        $this->assertDatabaseCount('account_deletion_requests', 0);
    }
}
