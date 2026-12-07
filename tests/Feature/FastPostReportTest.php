<?php

namespace Tests\Feature;

use App\Jobs\DeliverPostReport;
use App\Models\Post;
use App\Models\PostReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class FastPostReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_returns_json_after_saving_and_queueing_delivery(): void
    {
        $post = Post::create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Bildirilecek yazı', 'slug' => 'bildirilecek-yazi',
            'excerpt' => 'Özet', 'body' => 'İçerik',
            'is_published' => true, 'published_at' => now()->subMinute(),
        ]);
        $reporter = User::factory()->create();
        Bus::fake([DeliverPostReport::class]);

        $this->actingAs($reporter)->postJson(route('posts.report', $post), [
            'reason' => 'inappropriate', 'details' => 'İncelenmesini istiyorum.',
        ])->assertCreated()->assertJsonPath('message', 'Bildirimin alındı. İnceleme için yönetime iletildi.');

        $report = PostReport::query()->sole();
        $this->assertEquals($reporter->id, $report->user_id);
        $this->assertEquals($post->id, $report->post_id);
        $this->assertSame('pending', $report->status);
        Bus::assertDispatched(DeliverPostReport::class, fn ($job) => $job->reportId === $report->id);

        $this->postJson(route('posts.report', $post), ['reason' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->assertDatabaseCount('post_reports', 1);
        Bus::assertDispatchedTimes(DeliverPostReport::class, 1);
    }
}
