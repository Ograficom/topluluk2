<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\SitePage;
use App\Services\SitemapService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PostViewStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_real_views_are_visible_to_every_reader(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $post = Post::create([
            'user_id' => $author->id, 'title' => 'Public test preview', 'slug' => 'public-test-preview',
            'excerpt' => 'Text', 'body' => 'Text', 'views' => 330,
            'is_published' => true, 'published_at' => now()->subMinute(),
            'audience' => 'public',
        ]);

        $assertPreview = function ($response): void {
            $response->assertOk()
                ->assertDontSee('Test dahil')
                ->assertSee('data-post-stat="views">330</dd>', false)
                ->assertDontSee('data-post-stat="real_views"', false)
                ->assertDontSee('data-post-stat="test_views"', false);
        };

        $assertPreview($this->get(route('posts.index')));
        $assertPreview($this->actingAs($reader)->get(route('posts.index')));
        $assertPreview($this->actingAs($author)->get(route('posts.index')));
        $this->assertSame(330, (int) $post->fresh()->views);
    }

    public function test_reading_content_keeps_sitemap_lastmod_and_modification_dates_stable(): void
    {
        $this->travelTo(now()->subDays(2)->startOfSecond());
        $post = Post::create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Stable SEO date', 'slug' => 'stable-seo-date',
            'excerpt' => 'Summary', 'body' => 'Content', 'views' => 10,
            'is_published' => true, 'published_at' => now()->subMinute(),
            'audience' => 'public',
        ]);
        $page = SitePage::create([
            'title' => 'Stable info page', 'slug' => 'stable-info-page',
            'content' => 'Content', 'is_published' => true, 'views' => 3,
        ]);
        $postDate = $post->fresh()->updated_at->toAtomString();
        $pageDate = $page->fresh()->updated_at->toAtomString();
        $this->travelBack();
        // Kurulumun eklediği varsayılan sayfalar gerçek "şimdi" tarihlidir; geçmişe gidilmişken site haritasına girmezler.
        // Bu yüzden karşılaştırma bugüne dönüldükten sonra, okumadan hemen önce alınır.
        $before = app(SitemapService::class)->rebuild()['xml'];

        $this->get(route('posts.show', $post))->assertOk();
        $this->get(route('pages.show', $page->slug))->assertOk();
        $this->assertSame(11, (int) $post->fresh()->views);
        $this->assertSame(4, (int) $page->fresh()->views);
        $this->assertSame($postDate, $post->fresh()->updated_at->toAtomString());
        $this->assertSame($pageDate, $page->fresh()->updated_at->toAtomString());
        $this->assertSame($before, app(SitemapService::class)->rebuild()['xml']);
    }

    public function test_simulator_tables_are_removed(): void
    {
        $this->assertFalse(Schema::hasTable('post_view_test_counts'));
        $this->assertFalse(Schema::hasTable('post_view_test_settings'));
    }
}
