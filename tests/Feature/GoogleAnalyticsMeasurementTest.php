<?php

namespace Tests\Feature;

use App\Jobs\SendGoogleAnalyticsEvent;
use App\Services\GoogleAnalyticsMeasurement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAnalyticsMeasurementTest extends TestCase
{
    private function configure(): void
    {
        config([
            'services.ga4.enabled' => true,
            'services.ga4.measurement_id' => 'G-TEST123',
            'services.ga4.api_secret' => 'test-only-secret',
        ]);
    }

    private function consentRequest(bool $analytics, bool $withClient = true, bool $expired = false): Request
    {
        $cookies = ['ografi_cookie_consent' => json_encode([
            'version' => 2,
            'categories' => ['analytics' => $analytics],
            'updatedAt' => ($expired ? now()->subDays(181) : now())->toIso8601String(),
        ])];
        if ($withClient) $cookies['_ga'] = 'GA1.1.123456789.123456789';
        return Request::create('/posts', 'POST', [], $cookies);
    }

    public function test_google_tag_does_not_require_the_server_api_secret(): void
    {
        config([
            'services.ga4.enabled' => false,
            'services.ga4.tag_enabled' => true,
            'services.ga4.measurement_id' => 'G-W4KXGJNQJ4',
            'services.ga4.api_secret' => null,
        ]);
        $measurement = app(GoogleAnalyticsMeasurement::class);
        $this->assertTrue($measurement->tagConfigured());
        $this->assertFalse($measurement->configured());

        config(['services.ga4.tag_enabled' => false]);
        $this->assertFalse($measurement->tagConfigured());
    }

    public function test_tag_assistant_query_does_not_remove_the_consent_aware_tag(): void
    {
        $this->configure();
        config(['services.ga4.tag_enabled' => true]);

        $request = Request::create('/?gtm_debug=123', 'GET');
        $request->setRouteResolver(fn () => (new \Illuminate\Routing\Route('GET', '/', fn () => null))->name('posts.index'));
        $this->app->instance('request', $request);
        $html = view('layouts._ga4')->render();

        $this->assertStringContainsString('G-TEST123', $html);
        $this->assertStringContainsString('gtag/js?id=', $html);
        $this->assertStringContainsString('analytics_storage', $html);
        $this->assertStringNotContainsString('test-only-secret', $html);
    }

    public function test_public_directory_pages_have_distinct_privacy_preserving_events(): void
    {
        $this->configure();
        config(['services.ga4.tag_enabled' => true]);

        foreach ([
            ['tags.index', '/tags', 'tags_view'],
            ['tags.show', '/tags/private-example?ref=example', 'tag_view'],
            ['members.index', '/members?page=2', 'members_view'],
            ['legacy.rating-users', '/rating-users.html', 'members_view'],
        ] as [$route, $url, $event]) {
            $request = Request::create($url, 'GET');
            $request->setRouteResolver(fn () => (new \Illuminate\Routing\Route('GET', '/', fn () => null))->name($route));
            $this->app->instance('request', $request);
            $this->app['view']->flushState();
            $html = view('layouts._ga4')->render();
            $this->assertStringContainsString($event, $html);
            $this->assertStringContainsString('analytics_storage', $html);
            $this->assertStringNotContainsString('private-example', $html);
            $this->assertStringNotContainsString('test-only-secret', $html);
        }
    }

    public function test_only_valid_consented_client_events_are_queued(): void
    {
        Bus::fake();
        $this->configure();
        $measurement = app(GoogleAnalyticsMeasurement::class);
        $measurement->recordPublishedPost($this->consentRequest(false));
        $measurement->recordPublishedPost($this->consentRequest(true, false));
        $measurement->recordPublishedPost($this->consentRequest(true, true, true));
        Bus::assertNothingDispatched();

        $measurement->recordPublishedPost($this->consentRequest(true));
        Bus::assertDispatched(SendGoogleAnalyticsEvent::class, fn ($job) => $job->clientId === '123456789.123456789');
        Bus::assertDispatchedTimes(SendGoogleAnalyticsEvent::class, 1);
    }

    public function test_event_has_no_post_title_user_id_or_ad_personalization(): void
    {
        $this->configure();
        Http::preventStrayRequests();
        Http::fake(['https://www.google-analytics.com/mp/collect*' => Http::response('', 204)]);

        app(GoogleAnalyticsMeasurement::class)->sendPublishedPost('123456789.123456789', now()->getTimestamp());

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['client_id'] === '123456789.123456789'
            && $request['events'] === [['name' => 'post_published']]
            && $request['consent']['ad_personalization'] === 'DENIED'
            && ! isset($request['user_id'])
            && str_contains($request->url(), 'measurement_id=G-TEST123'));
    }

    public function test_only_allowlisted_community_events_are_queued_and_sent(): void
    {
        $this->configure();
        Bus::fake();
        $measurement = app(GoogleAnalyticsMeasurement::class);
        $events = ['sign_up', 'comment_published', 'post_reaction_added', 'comment_reaction_added',
            'pro_subscription_requested', 'pro_subscription_activated'];
        foreach ($events as $event) {
            $measurement->record($this->consentRequest(false), $event);
        }
        $measurement->record($this->consentRequest(true), 'arbitrary_event');
        Bus::assertNothingDispatched();
        foreach ($events as $event) {
            $measurement->record($this->consentRequest(true), $event);
            Bus::assertDispatched(SendGoogleAnalyticsEvent::class, fn ($job) => $job->event === $event);
        }
        Bus::assertDispatchedTimes(SendGoogleAnalyticsEvent::class, count($events));

        Http::preventStrayRequests();
        Http::fake(['https://www.google-analytics.com/mp/collect*' => Http::response('', 204)]);
        $measurement->sendEvent('123456789.123456789', now()->getTimestamp(), 'arbitrary_event');
        $measurement->sendEvent('123456789.123456789', now()->getTimestamp(), 'comment_published');
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['events'] === [['name' => 'comment_published']]);
    }

    public function test_debug_command_validates_without_sending_reportable_event(): void
    {
        $this->configure();
        Http::preventStrayRequests();
        Http::fake(['https://www.google-analytics.com/debug/mp/collect*' => Http::response(['validationMessages' => []])]);

        $this->artisan('analytics:ga4-check')->assertSuccessful();
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/debug/mp/collect')
            && $request['validation_behavior'] === 'ENFORCE_RECOMMENDATIONS');
    }
}
