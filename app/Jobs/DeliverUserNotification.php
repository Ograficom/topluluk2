<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\UserNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class DeliverUserNotification implements ShouldQueue
{
    use Queueable;

    // Delivery is not idempotent across email and browser push.
    public int $tries = 1;
    public int $timeout = 60;

    public function __construct(
        public int $recipientId,
        public string $category,
        public string $title,
        public string $message,
        public string $url,
        public ?string $senderName = null,
        public ?int $postId = null,
    ) {}

    public function handle(): void
    {
        $recipient = User::query()->find($this->recipientId);
        if (! $recipient) {
            return;
        }

        // SMTP settings can change while a queue worker is running.
        Mail::purge('smtp');
        UserNotificationService::send($recipient, $this->category, $this->title, $this->message, $this->url, $this->senderName ?? null, null, $this->postId ?? null);
    }
}
