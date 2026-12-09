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

    public function __construct(public string $clientId, public int $timestamp) {}

    public function handle(GoogleAnalyticsMeasurement $measurement): void
    {
        $measurement->sendPublishedPost($this->clientId, $this->timestamp);
    }
}
