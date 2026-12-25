<?php

namespace Tests\Feature;

use App\Filament\Pages\ReputationManagement;
use App\Filament\Pages\RewardBadges;
use App\Models\ReputationSetting;
use App\Models\TaskCompletion;
use App\Models\User;
use App\Services\ReputationService;
use Filament\Actions\Testing\TestAction;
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
        $this->get(route('tasks.index'))->assertOk()->assertDontSee('Rozetlerin');

        TaskCompletion::query()->create([
            'user_id' => $user->id, 'task_key' => 'video', 'task_name' => 'Video görevi',
            'reward_points' => 0, 'badge' => $badge, 'completed_at' => now(),
        ]);
        $this->get(route('profiles.show', $user))->assertOk()
            ->assertViewHas('earnedRewardBadges', fn ($badges) => $badges->contains('name', 'Video Gürmesi'));
        $this->get(route('collection.index'))->assertOk()->assertSee('Video Gürmesi');
    }

    public function test_admin_manages_and_gives_badges_from_the_table(): void
    {
        ReputationSetting::current()->update([
            'enabled' => true,
            'reward_badges' => [['name' => 'Seviye 1', 'required_points' => 100], ['name' => 'Video', 'required_points' => 0]],
            'tasks' => [['key' => 'v', 'title' => 'Video görevi', 'activity' => 'comments', 'target_count' => 3, 'reward_points' => 5, 'reward_badge' => 'Video', 'active' => true, 'starts_at' => now()->subDay()->toDateTimeString()]],
        ]);
        $member = User::factory()->create();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(RewardBadges::getUrl())->assertOk()->assertSee('Seviye 1')->assertSee('100 puan')->assertSee('Yeni rozet ekle');

        $page = Livewire::test(RewardBadges::class);
        $page->callAction('createBadge', ['name' => 'Seviye 1', 'position' => 1])->assertHasActionErrors(['name']);
        $page = Livewire::test(RewardBadges::class);
        $page->callAction('createBadge', ['name' => 'Yeni', 'required_points' => null, 'position' => 1])->assertHasNoActionErrors();
        $this->assertSame(['Yeni', 'Seviye 1', 'Video'], array_column(ReputationSetting::query()->find(1)->reward_badges, 'name'));

        $page->callAction(TestAction::make('editBadge')->table(md5('Video|1')), ['name' => 'Video Gürmesi', 'required_points' => '', 'position' => 3])->assertHasNoActionErrors();
        $settings = ReputationSetting::query()->find(1);
        $this->assertSame('Video Gürmesi', $settings->reward_badges[2]['name']);
        $this->assertNull($settings->reward_badges[2]['required_points']);
        $this->assertArrayNotHasKey('__key', $settings->reward_badges[2]);
        $this->assertSame('Video Gürmesi', $settings->tasks[0]['reward_badge']);

        $page->callAction('grantBadge', ['badge' => 'Video Gürmesi', 'users' => [$member->id]])->assertHasNoActionErrors();
        $this->assertSame(1, $member->taskCompletions()->where('badge->name', 'Video Gürmesi')->count());
        $this->get(route('profiles.show', $member))->assertViewHas('earnedRewardBadges', fn ($badges) => $badges->contains('name', 'Video Gürmesi'));
        $this->actingAs($member)->get(route('tasks.index'))->assertOk()->assertDontSee('Tamamladığım görevler');

        $this->actingAs(User::query()->where('is_admin', true)->first());
        $page->callAction(TestAction::make('revokeBadge')->table(md5('Video Gürmesi|1')), ['users' => [$member->id]])->assertHasNoActionErrors();
        $this->assertSame(0, $member->taskCompletions()->count());
        $page->callAction(TestAction::make('deleteBadge')->table(md5('Yeni|1')));
        $this->assertCount(2, ReputationSetting::query()->find(1)->reward_badges);

        // İtibar sayfasını kaydetmek rozetlere dokunmaz.
        $this->get(ReputationManagement::getUrl())->assertOk()->assertSee('Ödül rozetlerini yönet');
        Livewire::test(ReputationManagement::class)->call('save')->assertHasNoErrors();
        $this->assertCount(2, ReputationSetting::query()->find(1)->reward_badges);
    }

    public function test_completed_task_card_hides_link_and_reward_texts(): void
    {
        ReputationSetting::current()->update([
            'enabled' => true,
            'reward_badges' => [['name' => 'Seviye 1', 'required_points' => 100]],
            'tasks' => [['key' => 'ig', 'title' => 'Bizi takip et', 'activity' => 'social_follow', 'action_url' => 'https://www.instagram.com/ograficom/',
                'target_count' => 1, 'reward_points' => 10, 'reward_badge' => 'Seviye 1', 'active' => true, 'starts_at' => now()->subDay()->toDateTimeString()]],
        ]);
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('tasks.index'))->assertOk()
            ->assertSee('Göreve başla')->assertSee('Görevi tamamladım')->assertDontSee('Kazanılacak rozet');

        $user->taskCompletions()->create(['task_key' => 'ig', 'task_name' => 'Bizi takip et', 'reward_points' => 10, 'completed_at' => now()]);
        $this->get(route('tasks.index'))->assertOk()->assertSee('Bizi takip et')
            ->assertDontSee('class="eylem"', false)->assertDontSee('instagram.com/ograficom')->assertDontSee('Görevin onaylandı')->assertDontSee('Kazanılacak rozet');
    }

    public function test_members_cannot_open_the_badge_page(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get(RewardBadges::getUrl())->assertForbidden();
    }
}
