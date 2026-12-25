<?php

namespace Tests\Feature;

use App\Filament\Pages\ReputationManagement;
use App\Models\ReputationSetting;
use App\Models\TaskCompletion;
use App\Models\User;
use App\Services\ReputationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ManualRewardBadgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_badge_without_points_is_only_given_manually(): void
    {
        $badge = ['name' => 'Video Gürmesi', 'required_points' => null, 'description' => null];
        ReputationSetting::current()->update(['enabled' => true, 'reward_badges' => [$badge]]);
        $user = User::factory()->create();

        $this->assertNotSame('Video Gürmesi', app(ReputationService::class)->badgeFor(5000)['name']);
        $this->actingAs($user)->get(route('profiles.show', $user))->assertOk()
            ->assertViewHas('earnedRewardBadges', fn ($badges) => ! $badges->contains('name', 'Video Gürmesi'));
        $this->get(route('tasks.index'))->assertOk()->assertSee('Video Gürmesi · henüz kazanılmadı');

        TaskCompletion::query()->create([
            'user_id' => $user->id, 'task_key' => 'video', 'task_name' => 'Video görevi',
            'reward_points' => 0, 'badge' => $badge, 'completed_at' => now(),
        ]);
        $this->get(route('profiles.show', $user))->assertOk()
            ->assertViewHas('earnedRewardBadges', fn ($badges) => $badges->contains('name', 'Video Gürmesi'));
        $this->get(route('collection.index'))->assertOk()->assertSee('Video Gürmesi');
    }

    public function test_points_field_can_be_left_empty_in_admin(): void
    {
        ReputationSetting::current()->update(['reward_badges' => [['name' => 'Video Gürmesi', 'required_points' => 0]]]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $page = Livewire::test(ReputationManagement::class);
        $key = array_key_first($page->get('data.reward_badges'));
        $page->set("data.reward_badges.$key.required_points", '')->call('save')->assertHasNoErrors();

        $this->assertNull(ReputationSetting::query()->find(1)->reward_badges[0]['required_points']);
    }
}
