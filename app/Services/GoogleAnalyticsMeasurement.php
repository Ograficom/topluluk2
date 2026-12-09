<?php

namespace App\Services;

use App\Jobs\SendGoogleAnalyticsEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class GoogleAnalyticsMeasurement
{
    public function tagConfigured(): bool
    {
        return (bool) config('services.ga4.tag_enabled', true)
            && preg_match('/\AG-[A-Z0-9]+\z/', (string) config('services.ga4.measurement_id')) === 1;
    }

    public function configured(): bool
    {
        return (bool) config('services.ga4.enabled')
            && preg_match('/\AG-[A-Z0-9]+\z/', (string) config('services.ga4.measurement_id')) === 1
            && filled(config('services.ga4.api_secret'));
    }

    public function analyticsConsent(Request $request): bool
    {
        $raw = $request->cookie('ografi_cookie_consent');
        if (! is_string($raw)) return false;
        $value = json_decode($raw, true);
        if (! is_array($value) || ($value['version'] ?? null) !== 2
            || ($value['categories']['analytics'] ?? null) !== true
            || ! is_string($value['updatedAt'] ?? null)) return false;

        try {
            $timestamp = new \DateTimeImmutable($value['updatedAt']);
            $age = now()->getTimestamp() - $timestamp->getTimestamp();
            return $age >= 0 && $age < 15552000;
        } catch (\Throwable) {
            return false;
        }
    }

    public function clientId(Request $request): ?string
    {
        $cookie = $request->cookie('_ga');
        // Use the genuine Google tag client identifier, never a user ID or invented visitor.
        return is_string($cookie) && preg_match('/\AGA\d+\.\d+\.(\d{1,20}\.\d{1,20})\z/', $cookie, $matches)
            ? $matches[1] : null;
    }

    public function recordPublishedPost(Request $request): void
    {
        if (! $this->configured() || ! $this->analyticsConsent($request)) return;
        $clientId = $this->clientId($request);
        if ($clientId === null) return;

        try {
            Bus::dispatch(new SendGoogleAnalyticsEvent($clientId, now()->getTimestamp()));
        } catch (\Throwable) {
            // Analytics must never make an already saved post appear to have failed.
            Log::warning('GA4 event could not be queued.');
        }
    }

    private function payload(string $clientId, int $timestamp): array
    {
        return [
            'client_id' => $clientId,
            'timestamp_micros' => $timestamp * 1000000,
            'consent' => ['ad_user_data' => 'DENIED', 'ad_personalization' => 'DENIED'],
            'events' => [['name' => 'post_published']],
        ];
    }

    private function endpoint(bool $debug): string
    {
        $path = $debug ? '/debug/mp/collect' : '/mp/collect';
        return 'https://www.google-analytics.com'.$path.'?'.http_build_query([
            'measurement_id' => config('services.ga4.measurement_id'),
            'api_secret' => config('services.ga4.api_secret'),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function sendPublishedPost(string $clientId, int $timestamp): void
    {
        $age = now()->getTimestamp() - $timestamp;
        if (! $this->configured() || ! preg_match('/\A\d{1,20}\.\d{1,20}\z/', $clientId)
            || $age < 0 || $age > 300) return;
        try {
            $response = Http::asJson()->connectTimeout(2)->timeout(4)
                ->withoutRedirecting()->post($this->endpoint(false), $this->payload($clientId, $timestamp));
            if (! $response->successful()) Log::warning('GA4 event delivery returned an unsuccessful status.', ['status' => $response->status()]);
        } catch (\Throwable) {
            // Do not log the exception, full URL, secret, or client identifier.
            Log::warning('GA4 event delivery failed.');
        }
    }

    /** Debug endpoint only. It does not insert an event into Analytics reports. */
    public function validate(): bool
    {
        if (! $this->configured()) return false;
        $payload = $this->payload('123456789.123456789', now()->getTimestamp());
        $payload['validation_behavior'] = 'ENFORCE_RECOMMENDATIONS';

        try {
            $response = Http::asJson()->connectTimeout(2)->timeout(5)->withoutRedirecting()
                ->post($this->endpoint(true), $payload);
            return $response->successful() && $response->json('validationMessages') === [];
        } catch (\Throwable) {
            return false;
        }
    }
}
