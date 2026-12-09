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
