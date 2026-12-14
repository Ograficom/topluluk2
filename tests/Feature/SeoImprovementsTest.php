<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoImprovementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Cache::flush();
    }

    private function makePost(array $attributes): Post
    {
        static $n = 0;
        $n++;

        return Post::create(array_merge([
            'user_id' => User::factory()->create()->id, 'title' => 'Yazı '.$n, 'slug' => 'yazi-'.$n,
            'excerpt' => 'Özet', 'body' => 'Metin', 'is_published' => true, 'published_at' => now()->subDay(),
        ], $attributes));
    }

    private function jsonLd(string $html): array
    {
        preg_match_all('~<script type="application/ld\+json">\s*(.*?)\s*</script>~s', $html, $matches);

        return array_map(function (string $json) {
            $decoded = json_decode($json, true);
            $this->assertIsArray($decoded, 'Geçersiz JSON-LD: '.$json);

            return $decoded;
        }, $matches[1]);
    }

    public function test_home_has_recommended_title_meta_and_schema(): void
    {
        $channel = Channel::create(['name' => 'Türk Tarihi', 'slug' => 'turk-tarihi', 'is_active' => true]);
        $empty = Channel::create(['name' => 'Boş Kanal', 'slug' => 'bos-kanal', 'is_active' => true]);
        $this->makePost(['channel_id' => $channel->id]);

        $html = $this->get('/')->assertOk()->getContent();
        // Marka adı "Ografi" olduğunda sona eklenmez; test ortamında marka farklı olabilir.
        $this->assertStringContainsString('<title>Ografi | Bilgi, Fikir ve Topluluk Platformu', $html);
        $this->assertSame(1, substr_count($html, '<meta name="description"'));
        $this->assertStringContainsString('Türk tarihi, bilim, teknoloji, gezi', $html);
        // Ana sayfadaki "Konular" şeridi kaldırıldı (2026-12-13, Enes).
        $this->assertStringNotContainsString('r6-konu-serit', $html);

        $graph = collect($this->jsonLd($html))->firstWhere('@graph')['@graph'] ?? [];
        $this->assertSame(['Organization', 'WebSite'], array_column($graph, '@type'));
        $this->assertSame('SearchAction', $graph[1]['potentialAction']['@type']);

        // Filtreli/sayfalı listelerde konu satırı ve indeks davranışı.
        $this->get('/?sort=popular')->assertOk()->assertSee('noindex,follow', false);
        // Akıştaki görseller Google Görseller'de ana sayfa başlığıyla çıkmasın; yazı sayfası görsellerini indeksletir.
        $this->assertStringContainsString('<meta name="robots" content="index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1,noimageindex">', $html);
        $this->get('/?feed_time=123')->assertOk()->assertSee('<link rel="canonical" href="'.rtrim(url('/'), '/').'/">', false);
    }

    public function test_canonical_and_og_url_use_the_app_url_host_and_scheme(): void
    {
        config(['app.url' => 'https://ografi.com']);
        $this->assertSame('https://ografi.com/posts/a?page=2', \App\Support\CanonicalUrl::normalize('http://www.ografi.com/posts/a?page=2'));
        $this->assertSame('https://ografi.com/', \App\Support\CanonicalUrl::normalize('http://ografi.com'));
        $this->assertSame('https://baska.com/x', \App\Support\CanonicalUrl::normalize('https://baska.com/x'));

        $post = $this->makePost(['title' => 'Rua Han Kimdir?', 'slug' => 'rua-han-kimdir']);
        $html = $this->get('http://ografi.com/posts/rua-han-kimdir')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="https://ografi.com/posts/rua-han-kimdir">', $html);
        $this->assertStringContainsString('<meta property="og:url" content="https://ografi.com/posts/rua-han-kimdir">', $html);
        // Görseller yazı sayfasından, yazının kendi başlığıyla indekslenir.
        $this->assertStringContainsString('<title>Rua Han Kimdir?', $html);
        $this->assertStringNotContainsString('noimageindex', $html);
    }

    public function test_http_and_www_redirect_permanently_to_the_canonical_host_only_when_enabled(): void
    {
        config(['app.url' => 'https://ografi.com', 'seo.canonical_redirect_any_env' => true]);
        $this->get('http://ografi.com/channels?page=2')->assertStatus(301)->assertRedirect('https://ografi.com/channels?page=2');
        $this->get('https://www.ografi.com/tags')->assertStatus(301)->assertRedirect('https://ografi.com/tags');
        // Vekil sunucu arkasında döngü olmaz.
        $this->get('http://ografi.com/channels', ['X-Forwarded-Proto' => 'https'])->assertOk();
        $this->get('https://ografi.com/channels')->assertOk();
        // POST ve başka alan adları etkilenmez.
        $this->post('http://ografi.com/logout')->assertStatus(302);
        $this->get('http://baska-alan.test/channels')->assertOk();

        config(['seo.canonical_redirect' => false]);
        $this->get('http://ografi.com/channels')->assertOk();
    }

    public function test_channel_page_keeps_clean_canonical_without_topic_strip(): void
    {
        $channel = Channel::create(['name' => 'Türk Tarihi', 'slug' => 'turk-tarihi', 'is_active' => true, 'description' => 'Türk tarihi üzerine yazılar.']);
        $huns = Tag::create(['name' => 'Avrupa Hunları', 'slug' => 'avrupa-hunlari']);
        $other = Tag::create(['name' => 'Göktürkler', 'slug' => 'gokturkler']);
        $unused = Tag::create(['name' => 'Osmanlı Tarihi', 'slug' => 'osmanli-tarihi']);
        $post = $this->makePost(['channel_id' => $channel->id]);
        $post->tagRecords()->attach([$huns->id, $other->id]);

        $html = $this->get(route('channels.show', $channel))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        // Kanal sayfalarındaki "Konular" şeridi kaldırıldı (2026-12-13, Enes).
        $this->assertStringNotContainsString('r6-konu-serit', $html);
        $this->get(route('channels.show', $channel).'?sort=popular')->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('channels.show', $channel).'">', false)
            ->assertSee('noindex,follow', false);
        $types = array_column($this->jsonLd($html), '@type');
        $this->assertContains('CollectionPage', $types);
    }

    public function test_thin_tags_are_noindexed_and_left_out_of_the_sitemap(): void
    {
        $thin = Tag::create(['name' => 'Tek', 'slug' => 'tek']);
        $rich = Tag::create(['name' => 'Altın Orda', 'slug' => 'altin-orda']);
        $this->makePost([])->tagRecords()->attach([$thin->id, $rich->id]);
        $this->makePost([])->tagRecords()->attach([$rich->id]);
        $this->makePost(['is_published' => false])->tagRecords()->attach([$thin->id]);

        $this->get(route('tags.show', ['tag' => 'tek']))->assertOk()->assertSee('<meta name="robots" content="noindex,follow,noimageindex">', false);
        $this->get(route('tags.show', ['tag' => 'altin-orda']))->assertOk()->assertDontSee('<meta name="robots" content="noindex', false);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertNotFalse(simplexml_load_string($xml), 'Site haritası geçerli XML değil.');
        $this->assertStringContainsString('/tags/altin-orda</loc>', $xml);
        $this->assertStringNotContainsString('/tags/tek</loc>', $xml);
        $this->assertStringNotContainsString('?', implode('', array_map('strval', (array) simplexml_load_string($xml)->xpath('//*[local-name()="loc"]'))));
    }

    public function test_post_page_shows_dates_sources_heading_and_valid_article_schema(): void
    {
        $channel = Channel::create(['name' => 'Türk Tarihi', 'slug' => 'turk-tarihi', 'is_active' => true]);
        $post = $this->makePost([
            'title' => 'Rua Han Kimdir?', 'slug' => 'rua-han-kimdir', 'channel_id' => $channel->id,
            'published_at' => now()->subDays(10),
            'content_source' => "Türk Dünyası Ansiklopedisi|https://turkdunyasiansiklopedisi.gov.tr/rua",
        ]);
        DB::table('post_edit_histories')->insert(['post_id' => $post->id, 'editor_id' => $post->user_id, 'editor_name' => 'Yazar', 'edited_at' => now()->subDays(2)]);

        $html = $this->get(route('posts.show', $post))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<h2 id="r6-kaynaklar-baslik" class="r6-kaynaklar-baslik">Kaynaklar</h2>', $html);
        $this->assertStringContainsString('href="https://turkdunyasiansiklopedisi.gov.tr/rua"', $html);
        $this->assertStringContainsString('Yayın: <time', $html);
        $this->assertStringContainsString('Güncelleme: <time', $html);
        $this->assertStringContainsString('href="'.route('channels.show', $channel).'"', $html);

        $article = collect($this->jsonLd($html))->firstWhere('@type', 'BlogPosting');
        $this->assertNotNull($article);
        foreach (['headline', 'description', 'author', 'datePublished', 'dateModified', 'mainEntityOfPage'] as $field) {
            $this->assertArrayHasKey($field, $article);
        }
        $this->assertTrue(strtotime($article['dateModified']) > strtotime($article['datePublished']));
        $this->assertSame(1, substr_count($html, 'og:title'));
        $this->assertSame(1, substr_count($html, 'twitter:card'));
    }

    public function test_robots_txt_and_read_beacon_without_csrf(): void
    {
        $content = $this->get('/robots.txt')->assertOk()->getContent();
        foreach (['/admin', '/signin', '/signup', '/forgot-password', '/reset-password/', '/messenger', '/favorites', '/settings'] as $path) {
            $this->assertStringContainsString("Disallow: {$path}\n", $content);
        }
        $this->assertStringContainsString('Sitemap: ', $content);
        $this->assertStringNotContainsString("Disallow: /posts", $content);
        $this->assertStringNotContainsString("Disallow: /channels", $content);

        // Misafir okur (CSRF jetonu olmadan) okunma sayacına ulaşabilir.
        $post = $this->makePost([]);
        $this->withMiddleware()->post(route('posts.read', $post), [], ['User-Agent' => 'Mozilla/5.0'])->assertNoContent();
    }

    public function test_post_images_are_described_in_schema_and_channel_images_stay_out_of_the_sitemap(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Http\UploadedFile::fake()->image('kapak.jpg', 1200, 630)->storeAs('posts', 'rua-han.jpg', 'public');
        \Illuminate\Http\UploadedFile::fake()->image('kanal.jpg', 400, 400)->storeAs('channels', 'kanal.jpg', 'public');
        $channel = Channel::create(['name' => 'Türk Tarihi', 'slug' => 'turk-tarihi', 'is_active' => true, 'image_path' => 'channels/kanal.jpg']);
        $post = $this->makePost(['title' => 'Rua Han Kimdir?', 'slug' => 'rua-han', 'cover_image' => 'posts/rua-han.jpg', 'channel_id' => $channel->id]);

        $article = collect($this->jsonLd($this->get(route('posts.show', $post))->assertOk()->getContent()))->firstWhere('@type', 'BlogPosting');
        $image = $article['image'][0];
        $this->assertSame('ImageObject', $image['@type']);
        $this->assertSame('Rua Han Kimdir?', $image['name']);
        $this->assertTrue($image['representativeOfPage']);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('posts/rua-han.jpg</image:loc>', $xml);
        $this->assertStringNotContainsString('channels/kanal.jpg', $xml);
    }
}
