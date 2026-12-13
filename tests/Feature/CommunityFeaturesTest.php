<?php

namespace Tests\Feature;

use App\Models\Collectible;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CommunityFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Bus::fake();
        \App\Support\SchemaFeatures::flush();
    }

    private function body(array $paragraphs): string
    {
        return json_encode(['blocks' => array_map(fn ($text) => ['type' => 'paragraph', 'data' => ['text' => $text]], $paragraphs)]);
    }

    private function fields(array $extra = []): array
    {
        return array_merge([
            'title' => 'Topluluk özellikleri',
            'excerpt' => 'Kısa özet.',
            'body' => $this->body(['Birinci paragraf metni.', 'İkinci paragraf metni.', 'Üçüncü gizli paragraf metni.']),
            'tags' => 'deneme',
        ], $extra);
    }

    private function publishedPost(User $author, array $extra = []): Post
    {
        $this->actingAs($author)->post(route('posts.store'), $this->fields($extra))->assertRedirect();

        return Post::query()->latest('id')->firstOrFail();
    }

    public function test_author_can_feature_one_comment_and_others_cannot(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $post = $this->publishedPost($author);
        $first = Comment::create(['post_id' => $post->id, 'user_id' => $reader->id, 'body' => 'Eski yorum']);
        $second = Comment::create(['post_id' => $post->id, 'user_id' => $reader->id, 'body' => 'Yeni yorum']);

        $this->actingAs($reader)->postJson(route('posts.comments.pin', [$post, $first]))->assertForbidden();
        $this->actingAs($author)->postJson(route('posts.comments.pin', [$post, $first]))->assertOk()->assertJson(['pinned' => true]);
        $this->assertSame($first->id, (int) $post->fresh()->pinned_comment_id);

        $html = $this->actingAs($reader)->get(route('posts.show', $post))->assertOk()->assertSee('Yazarın seçtiği')->getContent();
        $this->assertLessThan(strpos($html, 'comment-'.$second->id.'"'), strpos($html, 'comment-'.$first->id.'"'));

        $this->actingAs($author)->postJson(route('posts.comments.pin', [$post, $first]))->assertOk()->assertJson(['pinned' => false]);
        $this->assertNull($post->fresh()->pinned_comment_id);
    }

    public function test_pro_only_post_shows_preview_to_others_and_full_text_to_pro_members(): void
    {
        $author = User::factory()->create();
        $author->forceFill(['pro_until' => now()->addMonth()])->save();
        $post = $this->publishedPost($author, ['is_pro_only' => '1']);
        $this->assertTrue($post->isProOnly());
        auth()->logout();

        $this->get(route('posts.show', $post))->assertOk()
            ->assertSee('Birinci paragraf metni.')
            ->assertDontSee('Üçüncü gizli paragraf metni.')
            ->assertSee('PRO üyelere özel')
            ->assertSee('"isAccessibleForFree":false', false);

        $pro = User::factory()->create();
        $pro->forceFill(['pro_until' => now()->addMonth()])->save();
        $this->actingAs($pro)->get(route('posts.show', $post))->assertOk()->assertSee('Üçüncü gizli paragraf metni.');

        // PRO olmayan yazar bu ayarı açamaz.
        $free = User::factory()->create();
        $freePost = $this->publishedPost($free, ['is_pro_only' => '1', 'title' => 'Ücretsiz yazar']);
        $this->assertFalse($freePost->isProOnly());
    }

    public function test_event_times_are_saved_and_shown(): void
    {
        $author = User::factory()->create(['timezone' => 'Europe/Istanbul']);
        $start = now()->setTimezone('Europe/Istanbul')->addDay()->setTime(20, 0);
        $post = $this->publishedPost($author, [
            'event_enabled' => '1',
            'event_timezone' => 'Europe/Istanbul',
            'event_starts_at' => $start->format('Y-m-d\TH:i'),
            'event_ends_at' => $start->copy()->addHour()->format('Y-m-d\TH:i'),
        ]);
        $this->assertTrue($post->event_starts_at->equalTo($start));
        $this->assertSame('upcoming', $post->eventState());
        $this->get(route('posts.show', $post))->assertOk()->assertSee('Canlı tartışma yakında')->assertSee('data-r6-etkinlik', false);

        $this->actingAs($author)->post(route('posts.store'), $this->fields([
            'title' => 'Geçmiş etkinlik',
            'event_enabled' => '1',
            'event_starts_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors('event_starts_at');
    }

    public function test_support_link_is_saved_only_as_https_and_shown_under_posts(): void
    {
        $author = User::factory()->create();
        $base = ['full_name' => 'Yazar Kişi'];
        $this->actingAs($author)->patch(route('settings.profile.update'), $base + ['support_url' => 'http://ornek.com/destek'])
            ->assertSessionHasErrors('support_url');
        $this->actingAs($author)->patch(route('settings.profile.update'), $base + ['support_url' => 'https://ornek.com/destek'])
            ->assertSessionHasNoErrors();
        $this->assertSame('https://ornek.com/destek', $author->fresh()->support_url);

        $post = $this->publishedPost($author->fresh());
        $this->get(route('posts.show', $post))->assertOk()->assertSee('Yazarı destekle')->assertSee('https://ornek.com/destek');
    }

    public function test_contributor_role_cannot_edit_but_editor_can(): void
    {
        $owner = User::factory()->create();
        $helper = User::factory()->create();
        $post = $this->publishedPost($owner);
        DB::table('post_collaborators')->insert(['post_id' => $post->id, 'user_id' => $helper->id, 'accepted_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $this->assertTrue($post->fresh()->canEdit($helper));

        $this->actingAs($helper)->post(route('collaborations.role', [$post, $helper->id]), ['role' => 'katki'])->assertForbidden();
        $this->actingAs($owner)->postJson(route('collaborations.role', [$post, $helper->id]), ['role' => 'katki'])->assertOk();
        $this->assertFalse($post->fresh()->canEdit($helper));
        $this->assertTrue($post->fresh()->coauthors()->whereKey($helper->id)->exists());
    }

    public function test_edits_keep_previous_text_and_only_editors_can_compare(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $post = $this->publishedPost($author);
        $this->actingAs($author)->patch(route('posts.update', $post), $this->fields([
            'body' => $this->body(['Birinci paragraf metni.', 'Değişen ikinci paragraf.']),
        ]))->assertRedirect();

        $entry = DB::table('post_edit_histories')->where('post_id', $post->id)->first();
        $this->assertStringContainsString('İkinci paragraf metni.', $entry->previous_text);
        $this->assertStringContainsString('Değişen ikinci paragraf.', $entry->current_text);

        $history = $this->actingAs($author)->getJson(route('posts.edit-history', $post))->assertOk()->json('entries.0');
        $this->assertNotEmpty($history['compare_url'] ?? null);
        $this->actingAs($reader)->getJson(route('posts.edit-history', $post))->assertOk()->assertJsonMissingPath('entries.0.compare_url');

        $this->actingAs($author)->getJson(route('posts.revision', [$post, $entry->id]))->assertOk()
            ->assertJsonPath('after.text', "Birinci paragraf metni.\nDeğişen ikinci paragraf.");
        $this->actingAs($reader)->getJson(route('posts.revision', [$post, $entry->id]))->assertForbidden();
    }

    public function test_search_filters_by_author_and_suggests_spelling(): void
    {
        $ali = User::factory()->create(['username' => 'ali']);
        $veli = User::factory()->create(['username' => 'veli']);
        $this->publishedPost($ali, ['title' => 'Kamçatka gezisi notları']);
        $this->publishedPost($veli, ['title' => 'Kamçatka yemekleri']);
        auth()->logout();

        $html = $this->get(route('posts.index', ['q' => 'Kamçatka', 'yazar' => 'veli']))->assertOk()->assertSee('1 yazı bulundu')->getContent();
        $this->assertStringContainsString('Kamçatka yemekleri', $html);
        $this->get(route('posts.index', ['q' => 'kamcatkka']))->assertOk()->assertSee('Bunu mu demek istediniz');
    }

    public function test_link_suggestions_return_public_posts(): void
    {
        $author = User::factory()->create();
        $this->publishedPost($author, ['title' => 'Bağlantı önerisi denemesi']);
        $this->actingAs($author)->getJson(route('posts.link-suggestions', ['q' => 'önerisi']))->assertOk()
            ->assertJsonPath('0.title', 'Bağlantı önerisi denemesi');
    }

    public function test_post_count_badge_is_awarded_on_first_post(): void
    {
        $badge = Collectible::create(['name' => 'İlk yazı', 'rule' => 'posts_count', 'threshold' => 1, 'is_active' => true]);
        $author = User::factory()->create();
        $this->publishedPost($author);
        $this->assertTrue(DB::table('user_collectibles')->where('user_id', $author->id)->where('collectible_id', $badge->id)->exists());
    }

    public function test_comment_box_offers_mentions_and_quote_action(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $post = $this->publishedPost($author);
        Comment::create(['post_id' => $post->id, 'user_id' => $author->id, 'body' => 'Alıntılanacak yorum']);
        $this->actingAs($reader)->get(route('posts.show', $post))->assertOk()
            ->assertSee('data-coauthor-suggestions', false)
            ->assertSee('data-r6-alinti=', false);
    }

    public function test_pages_work_before_the_new_migration_runs(): void
    {
        $author = User::factory()->create();
        $post = $this->publishedPost($author);
        $migration = require base_path('database/migrations/2026_12_13_100000_add_community_features.php');
        $migration->down();
        \App\Support\SchemaFeatures::flush();

        $this->actingAs($author)->get(route('posts.show', $post))->assertOk();
        $this->actingAs($author)->get(route('posts.create'))->assertOk();
        $this->actingAs($author)->get(route('settings.section', 'blog'))->assertOk();
        $this->actingAs($author)->patch(route('posts.update', $post), $this->fields(['body' => $this->body(['Yeni metin.'])]))->assertRedirect();
        $this->actingAs($author)->getJson(route('posts.edit-history', $post))->assertOk();
        auth()->logout();
        $this->get(route('posts.show', $post))->assertOk();
        $this->get(route('posts.index', ['q' => 'Topluluk']))->assertOk();
    }
}
