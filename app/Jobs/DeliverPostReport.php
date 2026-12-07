<?php

namespace App\Jobs;

use App\Models\PostReport;
use App\Services\AdminNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class DeliverPostReport implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 60;

    public function __construct(
        public int $reportId,
        public string $adminUrl,
        public string $postUrl,
    ) {}

    public function handle(): void
    {
        $report = PostReport::query()->with(['post', 'user'])->find($this->reportId);
        if (! $report) {
            return;
        }

        $title = $report->post?->title ?? 'Silinmiş yazı';
        $reporter = $report->user?->displayName() ?? 'Bir kullanıcı';

        try {
            AdminNotificationService::sendToAdmins(
                'Yeni yazı şikayeti',
                $reporter.' bir yazıyı şikayet etti: '.$title,
                $this->adminUrl,
                (int) $report->user_id,
                'post-report:'.$report->id,
            );
        } catch (Throwable $exception) {
            report($exception);
        }

        $recipient = config('mail.from.address');
        if (filled($recipient)) {
            Mail::raw(
                "Yeni yazı bildirimi\n\nYazı: {$title}\nBağlantı: ".$this->postUrl
                ."\nBildiren: ".$reporter
                ."\nNeden: {$report->reason}\nAçıklama: ".($report->details ?: 'Belirtilmedi')
                ."\nBildirim No: {$report->id}",
                fn ($message) => $message->to($recipient)->subject('[OgraFi] Yeni yazı bildirimi')
            );
        }
    }
}
