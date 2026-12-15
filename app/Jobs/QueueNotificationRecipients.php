<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Bus;

class QueueNotificationRecipients implements ShouldQueue
{
    use Queueable;

    // Avoid automatically repeating a partially dispatched fan-out.
    public int $tries = 1;
    public int $timeout = 60;

    public function __construct(
        public string $category,
        public string $title,
        public string $message,
        public string $url,
        public ?array $recipientIds = null,
        public ?int $maxUserId = null,
        public ?string $senderName = null,
        public ?int $postId = null,
    ) {}

    public function handle(): void
    {
        // Require an explicit recipient list or a bounded announcement audience.
        if ($this->recipientIds === null && $this->maxUserId === null) {
            return;
        }

        $query = User::query()->select('id');
        if ($this->recipientIds !== null) {
            $query->whereIntegerInRaw('id', $this->recipientIds);
        }
        if ($this->maxUserId !== null) {
            $query->where('id', '<=', $this->maxUserId);
        }

        $query->chunkById(100, function ($users): void {
            foreach ($users as $user) {
                Bus::dispatch(new DeliverUserNotification(
                    $user->id, $this->category, $this->title, $this->message, $this->url,
                    $this->senderName, $this->postId,
                ));
            }
        });
    }
}
