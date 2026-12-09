<?php

namespace Tests\Feature;

use App\Models\RssSource;
use App\Services\ExternalRssReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExternalRssRefreshTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_feed_has_distinct_nonempty_article_guids(): void
    {
        $channel = \App\Models\Channel::create(['name' => 'RSS', 'slug' => 'rss-test', 'is_active' => true]);
        foreach (['first', 'second'] as $slug) {
            \App\Models\Post::create([
                'channel_id' => $channel->id,
                'title' => 'RSS '.$slug, 'slug' => $slug,
                'excerpt' => 'Summary', 'body' => 'Text',
                'is_published' => true, 'published_at' => now()->subMinute(),
                'is_adult' => false, 'audience' => 'public',
            ]);
        }
        $response = $this->get(route('rss.all'))->assertOk();
        $xml = simplexml_load_string($response->getContent());
        $guids = [];
        foreach ($xml->channel->item as $item) {
            $this->assertSame((string) $item->link, (string) $item->guid);
            $this->assertNotSame('', (string) $item->guid);
            $guids[] = (string) $item->guid;
        }
        $this->assertCount(2, array_unique($guids));
    }

    public function test_refresh_prioritizes_recent_entries_and_bounds_article_requests(): void
    {
        config(['cache.default' => 'array']);
        $url = 'https://8.8.8.8/feed.xml';
        $source = RssSource::create([
            'name' => 'RSS test', 'url' => $url, 'url_hash' => hash('sha256', $url),
            'is_active' => true, 'auto_publish' => false,
        ]);
        $items = '';
        foreach (range(1, 8) as $i) {
            $items .= '<item><title>News '.$i.'</title><guid>item-'.$i.'</guid>'
                .'<link>https://8.8.8.8/article/'.$i.'</link>'
                .'<pubDate>'.now()->subDays(9 - $i)->toRssString().'</pubDate>'
                .'<description>Summary '.$i.'</description></item>';
        }
        $xml = '<rss version="2.0"><channel><title>News</title>'.$items.'</channel></rss>';
        $requests = [];
        Http::preventStrayRequests();
        Http::fake(function ($request) use ($url, $xml, &$requests) {
            if ($request->url() === $url) return Http::response($xml, 200);
            $requests[] = $request->url();
            return Http::response('', 503);
        });

        $reader = app(ExternalRssReader::class);
        $this->assertSame(8, $reader->fetchSource($source));
        $this->assertCount(6, $requests);
        $this->assertSame('https://8.8.8.8/article/8', $requests[0]);
        $this->assertSame(8, $source->items()->count());
        $this->assertNull($source->fresh()->last_error);

        $this->assertSame(8, $reader->fetchSource($source));
        $this->assertCount(8, $requests);
        $this->assertSame(8, $source->items()->count());

        $this->assertSame(8, $reader->fetchSource($source));
        $this->assertCount(8, $requests);

        $lock = Cache::lock('ografi.rss.source.'.$source->id, 900);
        $this->assertTrue($lock->get());
        try {
            $this->assertSame(0, $reader->fetchSource($source));
            $this->assertCount(8, $requests);
        } finally {
            $lock->release();
        }
    }
}
