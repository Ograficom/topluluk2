<?php

namespace Tests\Unit;

use App\Services\LaminasRssWriter;
use DOMDocument;
use DOMXPath;
use Laminas\Feed\Writer\Feed;
use PHPUnit\Framework\TestCase;

class LaminasRssWriterTest extends TestCase
{
    public function test_rss_contains_unicode_authors_categories_full_content_and_media(): void
    {
        if (! class_exists(Feed::class)) $this->markTestSkipped('Install laminas/laminas-feed to test the Laminas writer.');

        $link = 'https://ografi.com/posts/ornek';
        $feedUrl = 'https://ografi.com/feed/channels/bilim.xml';
        $xml = (new LaminasRssWriter())->render('Bilim & Teknoloji', 'Türkçe yazılar', 'https://ografi.com/channels/bilim', $feedUrl, 1760000000, [[
            'title' => 'Örnek & yazı',
            'link' => $link,
            'description' => 'Türkçe özet',
            'content' => '<p>Örnek içerik &amp; galeri</p>',
            'author' => 'Örnek Yazar',
            'published' => 1760000000,
            'categories' => ['Bilim', 'Türkçe'],
            'media' => [['url' => 'https://ografi.com/storage/image.jpg', 'alt' => 'Görsel & açıklama', 'caption' => 'Fotoğraf']],
        ]]);
        $dom = new DOMDocument();
        $this->assertTrue($dom->loadXML($xml, LIBXML_NONET));
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('atom', 'http://www.w3.org/2005/Atom');
        $xpath->registerNamespace('dc', 'http://purl.org/dc/elements/1.1/');
        $xpath->registerNamespace('media', 'http://search.yahoo.com/mrss/');
        $xpath->registerNamespace('content', 'http://purl.org/rss/1.0/modules/content/');
        $this->assertSame('Bilim & Teknoloji', $xpath->evaluate('string(/rss/channel/title)'));
        $this->assertSame($feedUrl, $xpath->evaluate('string(/rss/channel/atom:link[@rel="self"]/@href)'));
        $this->assertSame($link, $xpath->evaluate('string(/rss/channel/item/guid)'));
        $this->assertSame('Örnek Yazar', $xpath->evaluate('string(/rss/channel/item/dc:creator)'));
        $this->assertSame(2.0, $xpath->evaluate('count(/rss/channel/item/category)'));
        $this->assertSame('Görsel & açıklama', $xpath->evaluate('string(/rss/channel/item/media:content/media:title)'));
        $this->assertStringContainsString('Örnek içerik', $xpath->evaluate('string(/rss/channel/item/content:encoded)'));
    }
}
