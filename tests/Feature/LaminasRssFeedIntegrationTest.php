<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use App\Models\User;
use App\Services\RssFeedService;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Laminas\Feed\Writer\Feed;
use Tests\TestCase;

class LaminasRssFeedIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_image_alt_does_not_replace_feed_description_or_trigger_fallback(): void
    {
        if (! class_exists(Feed::class)) $this->markTestSkipped('Install laminas/laminas-feed.');

        $author = User::factory()->create();
        $channel = Channel::create(['name' => 'Bilim', 'slug' => 'bilim-rss-test', 'is_active' => true]);
        $image = 'https://ografi.com/storage/test-image.jpg';

        Post::withoutEvents(fn () => Post::create([
            'user_id' => $author->id,
            'channel_id' => $channel->id,
            'title' => 'Görselli yazı',
            'slug' => 'gorselli-rss-test',
            'excerpt' => 'Türkçe özet',
            'body' => json_encode(['blocks' => [
                ['type' => 'postImage', 'data' => ['path' => $image]],
            ]]),
            'media' => [$image],
            'is_published' => true,
            'is_spam' => false,
            'is_adult' => false,
            'audience' => 'public',
            'published_at' => now()->subMinute(),
        ]));

        Log::spy();
        $feeds = app(RssFeedService::class);
        foreach ([
            ['all', null, 'OgraFi üzerinde yayınlanan yazılar.'],
            ['channel', $channel->slug, 'Bilim kanalındaki yazılar.'],
        ] as [$type, $slug, $description]) {
            $dom = new DOMDocument();
            $this->assertTrue($dom->loadXML($feeds->xml($type, $slug), LIBXML_NONET));
            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('media', 'http://search.yahoo.com/mrss/');
            $this->assertSame($description, $xpath->evaluate('string(/rss/channel/description)'));
            $this->assertSame($image, $xpath->evaluate('string(/rss/channel/item/media:content/@url)'));
        }
        Log::shouldNotHaveReceived('warning')->withArgs(fn ($message) => is_string($message) && str_contains($message, 'Laminas RSS writer failed'));
    }
}
