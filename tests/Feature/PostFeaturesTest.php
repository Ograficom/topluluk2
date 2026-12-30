<?php

namespace Tests\Feature;

use App\Jobs\QueueNotificationRecipients;
use App\Mail\WeeklyDigest;
use App\Models\BookmarkFolder;
use App\Models\Channel;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PostFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function fields(array $extra = []): array
    {
        $words = implode(' ', array_fill(0, 420, 'kelime'));

        return array_merge([
            'title' => 'Türk boyları: İtelmenler',
            'excerpt' => 'Kamçatka yarımadasının yerli halkı.',
            'body' => json_encode(['blocks' => [['type' => 'paragraph', 'data' => ['text' => $words]]]]),
            'tags' => 'tarih, kamçatka',
        ], $extra);
    }

    public function test_draft_is_private_listed_and_can_be_published_later(): void
    {
        Bus::fake();
        $author = User::factory()->create(['timezone' => 'Europe/Istanbul']);
        $reader = User::factory()->create();
        $reader->following()->attach($author->id);

        $this->actingAs($author)->post(route('posts.store'), $this->fields(['publish_mode' => 'draft']))->assertRedirect();
        $post = Post::query()->firstOrFail();
        $this->assertTrue($post->is_draft);
        $this->assertFalse($post->is_published);
        Bus::assertNotDispatched(QueueNotificationRecipients::class);

        // Yazar önizler, başkası göremez, akışa düşmez.
        $this->get(route('posts.show', $post))->assertOk()->assertSee('r6-onizleme-bant', false)->assertSee('noindex', false);
        $this->get(route('posts.drafts'))->assertOk()->assertSee($post->title);
        $this->actingAs($reader)->get(route('posts.show', $post))->assertNotFound();
        $this->get(route('posts.index'))->assertDontSee($post->title);

        // Düzenlemede "Hemen" seçilince yayına girer ve takipçilere bildirim gider.
        $this->actingAs($author)->patch(route('posts.update', $post), $this->fields(['publish_mode' => 'now']))->assertRedirect();
        $post->refresh();
        $this->assertTrue($post->isLive());
        $this->assertFalse($post->is_draft);
        Bus::assertDispatched(QueueNotificationRecipients::class);
        $this->actingAs($reader)->get(route('posts.show', $post))->assertOk();
    }

    public function test_scheduled_post_goes_live_and_is_announced_once_by_the_scheduler(): void
    {
        Bus::fake();
        $author = User::factory()->create(['timezone' => 'Europe/Istanbul']);
        $reader = User::factory()->create();
        $reader->following()->attach($author->id);
        $at = now()->setTimezone('Europe/Istanbul')->addDay()->format('Y-m-d\TH:i');

        $this->actingAs($author)->post(route('posts.store'), $this->fields(['publish_mode' => 'schedule', 'publish_at' => $at]))
            ->assertRedirect()->assertSessionHas('status', fn ($message) => str_contains($message, 'tarihinde yayınlanacak'));
        $post = Post::query()->firstOrFail();
        $this->assertTrue($post->isScheduled());
        $this->assertTrue($post->publication_announcement_pending);
        Bus::assertNotDispatched(QueueNotificationRecipients::class);
        $this->actingAs($reader)->get(route('posts.show', $post))->assertNotFound();

        // Geçmiş bir zaman reddedilir.
        $this->actingAs($author)->post(route('posts.store'), $this->fields(['title' => 'Geçmiş', 'publish_mode' => 'schedule', 'publish_at' => now()->subHour()->format('Y-m-d\TH:i')]))
            ->assertSessionHasErrors('publish_at');

        $this->travel(2)->days();
        $this->artisan('posts:announce-scheduled')->assertSuccessful();
        $this->artisan('posts:announce-scheduled')->assertSuccessful();
        Bus::assertDispatchedTimes(QueueNotificationRecipients::class, 1);
        $this->assertFalse($post->refresh()->publication_announcement_pending);
        $this->actingAs($reader)->get(route('posts.show', $post))->assertOk();
    }

    public function test_poll_is_created_voted_once_and_shows_results(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $this->actingAs($author)->post(route('posts.store'), $this->fields([
            'poll_enabled' => '1', 'poll_question' => 'Hangisi?', 'poll_options' => ['Birinci', 'İkinci', '', 'birinci'], 'poll_duration' => '7',
        ]))->assertRedirect();
        $post = Post::query()->firstOrFail();
        $this->assertTrue($post->has_poll);
        $poll = $post->poll()->with('options')->firstOrFail();
        $this->assertSame(['Birinci', 'İkinci'], $poll->options->pluck('text')->all());
        $this->assertTrue($poll->closes_at->isFuture());

        // Tek seçenekli anket reddedilir.
        $this->post(route('posts.store'), $this->fields(['title' => 'Tek', 'poll_enabled' => '1', 'poll_options' => ['Yalnız']]))->assertSessionHasErrors('poll_options');

        $this->actingAs($voter)->get(route('posts.show', $post))->assertOk()->assertSee('data-r6-anket-form', false);
        $option = $poll->options->first();
        $this->postJson(route('posts.poll.vote', $post), ['option' => $option->id])->assertOk()->assertJsonPath('voted', true)
            ->assertJsonFragment(['voted' => true]);
        $this->postJson(route('posts.poll.vote', $post), ['option' => $poll->options->last()->id])->assertOk();
        $this->assertSame(1, $poll->refresh()->votes_count);
        $this->assertSame(1, $option->refresh()->votes_count);
        $this->get(route('posts.show', $post))->assertOk()->assertSee('%100', false)->assertDontSee('data-r6-anket-form', false);

        // Oy almış anketin seçenekleri düzenlemede değişmez.
        $this->actingAs($author)->patch(route('posts.update', $post), $this->fields(['poll_enabled' => '1', 'poll_options' => ['X', 'Y']]))->assertRedirect();
        $this->assertSame(['Birinci', 'İkinci'], $post->poll()->firstOrFail()->options()->pluck('text')->all());
    }

    public function test_tag_follow_feeds_and_notifies_followers(): void
    {
        Bus::fake();
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $tag = Tag::create(['name' => 'tarih', 'slug' => 'tarih']);

        $this->actingAs($reader)->postJson(route('tags.follow', ['tag' => 'tarih']))->assertOk()->assertJsonPath('tag_following', true);
        $this->get(route('tags.show', ['tag' => 'tarih']))->assertOk()->assertSee('Takip ediliyor');
        $this->get(route('subscriptions.index'))->assertOk()->assertSee('#tarih');

        $this->actingAs($author)->post(route('posts.store'), $this->fields())->assertRedirect();
        Bus::assertDispatched(QueueNotificationRecipients::class, fn ($job) => in_array($reader->id, $job->recipientIds, true));
        $post = Post::query()->firstOrFail();
        $this->actingAs($reader)->get(route('community.following'))->assertOk()->assertSee($post->title);

        $this->postJson(route('tags.follow', ['tag' => 'tarih']))->assertOk()->assertJsonPath('tag_following', false);
        $this->assertFalse($reader->followedTags()->whereKey($tag->id)->exists());
    }

    public function test_series_box_lists_parts_with_previous_and_next(): void
    {
        $author = User::factory()->create();
        $this->actingAs($author);
        foreach (['Bölüm bir', 'Bölüm iki', 'Bölüm üç'] as $title) {
            $this->post(route('posts.store'), $this->fields(['title' => $title, 'series_title' => 'Türk boyları']))->assertRedirect();
        }
        $series = $author->postSeries()->firstOrFail();
        $this->assertSame(1, $author->postSeries()->count());
        $second = Post::query()->where('title', 'Bölüm iki')->firstOrFail();
        $this->assertSame(2, $second->series_position);

        $this->get(route('posts.show', $second))->assertOk()
            ->assertSee('Seri · 2/3')->assertSee('Önceki bölüm')->assertSee('Sonraki bölüm')->assertSee('Bölüm üç');
        $this->get(route('series.show', $series))->assertOk()->assertSee('Türk boyları')->assertSee('Bölüm bir');

        // Seriden çıkarma.
        $this->patch(route('posts.update', $second), $this->fields(['title' => 'Bölüm iki', 'series_id' => '', 'series_title' => '']))->assertRedirect();
        $this->assertNull($second->refresh()->series_id);
    }

    public function test_ai_switch_shows_the_icon_next_to_the_time(): void
    {
        config(['redesign.enabled' => true]);
        $this->actingAs(User::factory()->create())->post(route('posts.store'), $this->fields(['title' => 'Yapay zekâlı', 'ai_content_disclosure' => '1']))->assertSessionHasNoErrors();
        $post = Post::query()->where('title', 'Yapay zekâlı')->sole();
        $this->assertTrue($post->ai_generated);
        $this->get(route('posts.show', $post))->assertOk()->assertSee('r6-yz', false)->assertSee('yapay zekâ verileri içerir');
        $this->patch(route('posts.update', $post), $this->fields(['ai_content_disclosure' => '0']))->assertSessionHasNoErrors();
        $this->get(route('posts.show', $post->fresh()))->assertOk()->assertDontSee('r6-yz', false);
    }

    public function test_a_post_carries_at_most_five_tags(): void
    {
        $author = User::factory()->create();
        $this->actingAs($author)->post(route('posts.store'), $this->fields(['title' => 'Çok etiketli', 'tags' => 'a1, a2, a3, a4, a5, a6']))->assertSessionHasErrors('tags');
        $this->assertDatabaseMissing('posts', ['title' => 'Çok etiketli']);
        $this->post(route('posts.store'), $this->fields(['title' => 'Beş etiketli', 'tags' => '#a1 #a2 #a3 #a4 #a5 #A1']))->assertSessionHasNoErrors();
        $post = Post::query()->where('title', 'Beş etiketli')->sole();
        $this->assertCount(5, $post->tags);
        $this->patch(route('posts.update', $post), $this->fields(['tags' => 'a1, a2, a3, a4, a5, yeni']))->assertSessionHasErrors('tags');

        // Sınırdan önce yazılmış yazı eski etiketleriyle kaydedilebilir, yenisi eklenemez.
        $post->update(['tags' => ['a1', 'a2', 'a3', 'a4', 'a5', 'a6', 'a7']]);
        $this->patch(route('posts.update', $post), $this->fields(['tags' => 'a1, a2, a3, a4, a5, a6, a7']))->assertSessionHasNoErrors();
        $this->patch(route('posts.update', $post), $this->fields(['tags' => 'a1, a2, a3, a4, a5, a6, yeni']))->assertSessionHasErrors('tags');
    }

    public function test_bookmark_folders_organize_and_share_saved_posts(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create(['username' => 'okur']);
        $post = Post::create(['user_id' => $author->id, 'title' => 'Kaydedilecek yazı', 'slug' => 'kaydedilecek-yazi', 'excerpt' => 'Özet', 'body' => 'Metin', 'is_published' => true, 'published_at' => now()->subHour()]);
        $other = Post::create(['user_id' => $author->id, 'title' => 'Diğer yazı', 'slug' => 'diger-yazi', 'excerpt' => 'Özet', 'body' => 'Metin', 'is_published' => true, 'published_at' => now()->subHour()]);
        $reader->bookmarks()->attach([$post->id, $other->id]);

        $this->actingAs($reader)->post(route('favorites.folders.store'), ['name' => 'Okunacaklar'])->assertRedirect(route('favorites.index', ['klasor' => 'okunacaklar']));
        $folder = BookmarkFolder::query()->firstOrFail();
        $this->postJson(route('posts.bookmarks.folder', $post), ['folder' => $folder->id])->assertOk();
        $inFolder = $this->get(route('favorites.index', ['klasor' => 'okunacaklar']))->assertOk()->assertSee('Kaydedilecek yazı')->getContent();
        $this->assertSame(1, substr_count($inFolder, 'data-r6-favori'));
        $all = $this->get(route('favorites.index'))->assertOk()->assertSee('Kaydedilecek yazı')->assertSee('Diğer yazı')->getContent();
        $this->assertSame(2, substr_count($all, 'data-r6-favori'));

        // Yer imi simgesinin klasör menüsü
        $this->getJson(route('favorites.folders.choices', ['post' => $post->id]))->assertOk()->assertJson(['current' => $folder->id, 'folders' => [['id' => $folder->id, 'name' => 'Okunacaklar']], 'can_create' => true]);
        $this->getJson(route('favorites.folders.choices', ['post' => $other->id]))->assertOk()->assertJson(['current' => null]);
        $this->actingAs($author)->getJson(route('favorites.folders.choices', ['post' => $post->id]))->assertOk()->assertJson(['current' => null, 'folders' => []]);
        $this->actingAs($reader);
        $reel = \App\Models\Reel::query()->create(['platform' => 'youtube', 'external_id' => 'klasorlureel', 'url' => 'https://www.youtube.com/shorts/klasorlureel', 'title' => 'Klasörlü reels', 'published_at' => now()]);
        $this->postJson(route('reels.save.folder', $reel), ['folder' => $folder->id])->assertOk();
        $this->getJson(route('favorites.folders.choices', ['reel' => $reel->id]))->assertJson(['current' => $folder->id]);
        $this->get(route('favorites.index', ['klasor' => 'okunacaklar']))->assertOk()->assertSee('Klasörlü reels');
        $this->actingAs($author)->postJson(route('reels.save.folder', $reel), ['folder' => $folder->id])->assertNotFound();

        // Gizli klasör başkasına kapalı; paylaşılınca açılır.
        $publicUrl = route('favorites.folders.public', ['identifier' => 'okur', 'folder' => 'okunacaklar']);
        $this->actingAs($author)->get($publicUrl)->assertNotFound();
        $this->actingAs($reader)->patch(route('favorites.folders.update', $folder), ['is_public' => '1'])->assertRedirect();
        $this->actingAs($author)->get($publicUrl)->assertOk()->assertSee('Kaydedilecek yazı');

        // Başkasının klasörü değiştirilemez; klasör silinince yazı favoride kalır.
        $this->patch(route('favorites.folders.update', $folder), ['name' => 'Ele geçir'])->assertNotFound();
        $this->actingAs($reader)->delete(route('favorites.folders.destroy', $folder))->assertRedirect();
        $this->assertTrue($reader->bookmarks()->whereKey($post->id)->exists());
    }

    public function test_author_statistics_track_views_sources_and_reads(): void
    {
        $author = User::factory()->create();
        $post = Post::create(['user_id' => $author->id, 'title' => 'Ölçülen yazı', 'slug' => 'olculen-yazi', 'excerpt' => 'Özet', 'body' => $this->fields()['body'], 'is_published' => true, 'published_at' => now()->subDay()]);

        $browser = ['HTTP_USER_AGENT' => 'Mozilla/5.0 (X11; Linux x86_64) Firefox/120.0'];
        $this->withServerVariables($browser + ['HTTP_REFERER' => 'https://www.google.com/search?q=itelmen'])->get(route('posts.show', $post))->assertOk();
        $this->withServerVariables($browser + ['HTTP_REFERER' => 'https://t.co/abc'])->get(route('posts.show', $post))->assertOk();
        $this->withServerVariables(['HTTP_USER_AGENT' => 'Googlebot/2.1'])->get(route('posts.show', $post))->assertOk();
        $reader = User::factory()->create();
        $this->actingAs($reader)->withServerVariables($browser)->post(route('posts.read', $post))->assertNoContent();
        $this->actingAs($reader)->withServerVariables($browser)->post(route('posts.read', $post))->assertNoContent();

        $row = DB::table('post_daily_stats')->where('post_id', $post->id)->first();
        $this->assertSame(2, (int) $row->views);
        $this->assertSame(1, (int) $row->src_search);
        $this->assertSame(1, (int) $row->src_social);
        $this->assertSame(1, (int) $row->completed_reads);

        $this->actingAs($author)->get(route('author-statistics.index', ['gun' => 7]))->assertOk()
            ->assertSee('İstatistiklerim')->assertSee('Ölçülen yazı')->assertSee('Arama motorları')->assertSee('%50', false);
        // Yazarın kendi ziyareti sayılmaz.
        $this->get(route('posts.show', $post))->assertOk();
        $this->assertSame(2, (int) DB::table('post_daily_stats')->where('post_id', $post->id)->value('views'));
    }

    public function test_weekly_digest_is_opt_in_personal_and_unsubscribable(): void
    {
        Mail::fake();
        $author = User::factory()->create();
        $reader = User::factory()->create(['email_verified_at' => now()]);
        $reader->following()->attach($author->id);
        Post::create(['user_id' => $author->id, 'title' => 'Haftanın yazısı', 'slug' => 'haftanin-yazisi', 'excerpt' => 'Özet', 'body' => 'Metin', 'is_published' => true, 'published_at' => now()->subDays(2), 'views' => 40]);

        $this->artisan('digest:weekly')->assertSuccessful();
        Mail::assertNothingSent();

        $reader->forceFill(['notification_preferences' => ['weekly_digest' => true]])->save();
        $this->artisan('digest:weekly')->assertSuccessful();
        Mail::assertSent(WeeklyDigest::class, fn (WeeklyDigest $mail) => $mail->hasTo($reader->email) && $mail->personal && $mail->posts->pluck('title')->contains('Haftanın yazısı'));
        $this->artisan('digest:weekly')->assertSuccessful();
        Mail::assertSentCount(1);

        $mail = new WeeklyDigest($reader, collect(), true);
        $this->assertStringContainsString('Haftanın', (new WeeklyDigest($reader, Post::all(), true))->render());
        $this->get(URL::signedRoute('digest.unsubscribe', ['user' => $reader->id]))->assertRedirect();
        $this->assertFalse((bool) data_get($reader->refresh()->notification_preferences, 'weekly_digest'));
        $this->get(route('digest.unsubscribe', ['user' => $reader->id]))->assertForbidden();
    }

    public function test_reading_time_is_shown_for_long_posts_only(): void
    {
        $author = User::factory()->create();
        $long = Post::create(['user_id' => $author->id, 'title' => 'Uzun', 'slug' => 'uzun', 'excerpt' => 'Özet', 'body' => $this->fields()['body'], 'is_published' => true, 'published_at' => now()->subHour()]);
        $short = Post::create(['user_id' => $author->id, 'title' => 'Kısa', 'slug' => 'kisa', 'excerpt' => 'Özet', 'body' => 'Kısa metin', 'is_published' => true, 'published_at' => now()->subHour()]);

        $this->assertSame(3, \App\Support\ReadingTime::minutes($long));
        $this->assertNull(\App\Support\ReadingTime::minutes($short));
        $this->get(route('posts.show', $long))->assertOk()->assertSee('3 dk okuma')->assertSee('data-r6-okuma-cubugu', false);
        $this->get(route('posts.show', $short))->assertOk()->assertDontSee('data-r6-okuma-cubugu', false)->assertDontSee('data-r6-okuma-dk="3"', false);
    }

    public function test_composer_renders_new_controls(): void
    {
        $author = User::factory()->create();
        $this->actingAs($author)->get(route('posts.create'))->assertOk()
            ->assertSee('data-r6-yayin-zamani', false)->assertSee('data-r6-anket-duzen', false)->assertSee('data-r6-seri-secim', false);
    }

    public function test_legacy_design_pages_still_render(): void
    {
        config(['redesign.enabled' => false, 'redesign.preview' => false]);
        $author = User::factory()->create();
        $this->actingAs($author)->post(route('posts.store'), $this->fields(['poll_enabled' => '1', 'poll_options' => ['A', 'B']]))->assertRedirect();
        $post = Post::query()->firstOrFail();
        $this->get(route('posts.create'))->assertOk()->assertSee('data-r6-yayin-zamani', false);
        $this->get(route('posts.edit', $post))->assertOk()->assertSee('data-r6-anket-duzen', false);
        $this->get(route('posts.show', $post))->assertOk();
        $this->get(route('favorites.index'))->assertOk();
        $this->get(route('subscriptions.index'))->assertOk();
        $this->get(route('posts.drafts'))->assertOk();
        $this->get(route('author-statistics.index'))->assertOk();
    }
}
