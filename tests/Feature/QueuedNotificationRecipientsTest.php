<?php

namespace Tests\Feature;

use App\Jobs\DeliverUserNotification;
use App\Jobs\QueueNotificationRecipients;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class QueuedNotificationRecipientsTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_notifications_dispatch_only_selected_existing_recipients(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $other = User::factory()->create();
        Bus::fake([DeliverUserNotification::class]);

        (new QueueNotificationRecipients('posts', 'Yeni yazı', 'İçerik', '/post',
            recipientIds: [$first->id, $first->id, $second->id]))->handle();

        Bus::assertDispatchedTimes(DeliverUserNotification::class, 2);
        Bus::assertDispatched(DeliverUserNotification::class, fn ($job) => $job->recipientId === $first->id && $job->category === 'posts');
        Bus::assertDispatched(DeliverUserNotification::class, fn ($job) => $job->recipientId === $second->id);
        Bus::assertNotDispatched(DeliverUserNotification::class, fn ($job) => $job->recipientId === $other->id);
    }

    public function test_announcement_excludes_users_created_after_its_audience_cutoff(): void
    {
        $first = User::factory()->create();
        $cutoff = User::factory()->create();
        $later = User::factory()->create();
        Bus::fake([DeliverUserNotification::class]);

        (new QueueNotificationRecipients('announcements', 'Duyuru', 'İçerik', '/',
            maxUserId: $cutoff->id))->handle();

        Bus::assertDispatched(DeliverUserNotification::class, fn ($job) => $job->recipientId === $first->id && $job->category === 'announcements');
        Bus::assertDispatched(DeliverUserNotification::class, fn ($job) => $job->recipientId === $cutoff->id);
        Bus::assertNotDispatched(DeliverUserNotification::class, fn ($job) => $job->recipientId === $later->id);
    }
}
