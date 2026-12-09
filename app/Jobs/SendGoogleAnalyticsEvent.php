<?php

namespace App\Jobs;

use App\Services\GoogleAnalyticsMeasurement;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendGoogleAnalyticsEvent implements ShouldQueue, ShouldBeEncrypted
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 10;

    public string $event = 'post_published';

    public function __construct(public string $clientId, public int $timestamp, string $event = 'post_published')
    {
        $this->event = $event;
    }

    public function handle(GoogleAnalyticsMeasurement $measurement): void
    {
        $measurement->sendEvent($this->clientId, $this->timestamp, $this->event);
    }
}
