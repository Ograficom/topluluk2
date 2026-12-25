<?php

namespace Tests\Feature;

use App\Filament\Pages\ReputationManagement;
use App\Models\ReputationSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WatchVideoTaskTest extends TestCase
{
    use RefreshDatabase;

    private const VIDEO = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';

    private function task(array $extra = []): array
    {
        return [
            'key' => 'video-test', 'title' => 'Tanıtım videosu', 'description' => 'Kısa tanıtım açıklaması', 'activity' => 'watch_video', 'action_url' => self::VIDEO,
            'watch_seconds' => 90, 'target_count' => 1, 'reward_points' => 25, 'active' => true,
            'starts_at' => now()->subHour()->toDateTimeString(), ...$extra,
        ];
    }

    public function test_reward_is_given_once_only_after_the_watch_time(): void
    {
        ReputationSetting::current()->update(['enabled' => true, 'tasks' => [$this->task()]]);
        $user = User::factory()->create(['email_verified_at' => now(), 'is_company' => false]);
        $video = route('tasks.video', ['taskKey' => 'video-test']);
        $submit = route('tasks.submit', ['taskKey' => 'video-test']);

        $this->get($video)->assertRedirect(route('login'));
        $this->get(route('tasks.index'))->assertOk()->assertSee('Tanıtım videosu')->assertSee('ve görev ilerlemeni takip et')
            ->assertDontSee('Kısa tanıtım açıklaması')->assertDontSee('class="eylem"', false)->assertDontSee(self::VIDEO, false);

        $this->actingAs($user)->get(route('tasks.index'))->assertOk()
            ->assertSee('Kısa tanıtım açıklaması')->assertSee('Videoyu izle')->assertSee($video, false)->assertSee('en az 1 dakika 30 saniye');
        $this->post($submit)->assertSessionHasErrors('external_username');
        $this->get($video)->assertRedirect(self::VIDEO);
        $this->travel(60)->seconds();
        $this->get($video)->assertRedirect(self::VIDEO);
        $this->post($submit)->assertSessionHasErrors('external_username');
        $this->assertSame(0, $user->taskCompletions()->count());

        $this->travel(31)->seconds();
        $this->post($submit)->assertSessionHasNoErrors()->assertSessionHas('task_status');
        $this->post($submit)->assertSessionHas('task_status', 'Bu görevi zaten tamamladın.');
        $this->assertSame(1, $user->taskCompletions()->count());
        $this->assertSame(25, (int) $user->reputationTransactions()->where('event_key', 'like', 'task:%')->sum('points'));
        $this->get(route('tasks.index'))->assertOk()->assertDontSee('class="eylem"', false);
    }

    public function test_ended_or_other_tasks_are_not_accepted(): void
    {
        ReputationSetting::current()->update(['enabled' => true, 'tasks' => [
            $this->task(['ends_at' => now()->subMinute()->toDateTimeString()]),
            $this->task(['key' => 'takip', 'activity' => 'social_follow']),
        ]]);
        $this->actingAs(User::factory()->create(['email_verified_at' => now(), 'is_company' => false]));
        $this->post(route('tasks.submit', ['taskKey' => 'video-test']))->assertStatus(422);
        $this->get(route('tasks.video', ['taskKey' => 'takip']))->assertNotFound();
    }

    public function test_admin_can_save_a_video_task(): void
    {
        ReputationSetting::current()->update(['tasks' => [$this->task(['target_count' => 3])]]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $page = Livewire::test(ReputationManagement::class)->assertSee('Video bağlantısı')->assertSee('En az izleme süresi');
        $key = array_key_first($page->get('data.tasks'));
        $page->set("data.tasks.$key.action_url", '')->call('save')->assertHasErrors(["data.tasks.$key.action_url"]);
        $page->set("data.tasks.$key.action_url", self::VIDEO)->set("data.tasks.$key.watch_seconds", 45)->call('save')->assertHasNoErrors();
        $task = ReputationSetting::query()->find(1)->tasks[0];
        $this->assertSame([45, 1], [(int) $task['watch_seconds'], $task['target_count']]);
    }
}
