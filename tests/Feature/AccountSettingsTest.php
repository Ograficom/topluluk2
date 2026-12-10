<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use App\Models\PostReaction;
use App\Models\ProSubscription;
use App\Models\User;
use App\Support\FeedFilters;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Yeni ayarlar bölümü (2026-12-03): bölüm sayfaları, yorum izni, akış ve filtreler, görünüş, Pro abonelik ve yönetici onayı.
 */
class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['redesign.enabled' => true]);
    }

    public function test_settings_list_and_every_section_render(): void
    {
        $user = User::factory()->create(['username' => 'ayarci']);

        $this->actingAs($user)->get(route('settings.edit'))->assertOk()
            ->assertSee('Blog ayarları')->assertSee('Pro abonelik')->assertSee(route('settings.section', 'akis'), false);

        foreach (['blog' => 'Takma ad', 'akis' => 'Gizlenen kelimeler', 'engellenenler' => 'Engellediğin kimse yok', 'genel' => 'Giriş yöntemleri',
            'tasarim' => 'Özel temalar', 'bildirimler' => 'Yeni takipçiler', 'pro' => 'Reklamsız okuma'] as $section => $text) {
            $this->actingAs($user)->get(route('settings.section', $section))->assertOk()->assertSee($text);
        }

        // sitenin eski sekme adresleri karşılık gelen bölümü açar
        $this->actingAs($user)->get(route('settings.edit', ['tab' => 'blacklist']))->assertOk()->assertSee('Engellediğin kimse yok');
        $this->actingAs($user)->get('/settings/olmayan')->assertNotFound();
    }

    public function test_old_design_still_gets_its_own_settings_page(): void
    {
        config(['redesign.enabled' => false]);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('settings.section', 'blog'))->assertOk()->assertDontSee('data-tasarim="yeni"', false);
    }

    public function test_comment_policy_is_saved_and_enforced(): void
    {
        [$author, $post] = $this->authorWithPost();
        $reader = User::factory()->create();

        $this->actingAs($author)->patch(route('settings.comments.update'), ['comment_policy' => 'sometimes'])->assertSessionHasErrors('comment_policy');
        $this->actingAs($author)->patch(route('settings.comments.update'), ['comment_policy' => 'nobody'])->assertSessionHasNoErrors();
        $this->assertSame('nobody', $author->fresh()->comment_policy);

        $this->actingAs($reader)->post(route('posts.comments.store', $post), ['body' => 'Kapalıyken yorum'])->assertSessionHasErrors('body');
        $this->actingAs($author)->post(route('posts.comments.store', $post), ['body' => 'Yazarın kendi yorumu'])->assertSessionHasNoErrors();
        $this->actingAs($reader)->get(route('posts.show', $post))->assertOk()->assertSee('Yazar bu yazıya yorumları kapattı.');

        $author->forceFill(['comment_policy' => 'followers'])->save();
        $this->actingAs($reader)->post(route('posts.comments.store', $post), ['body' => 'Takip etmeden yorum'])->assertSessionHasErrors('body');
        $reader->following()->attach($author->id);
        $this->actingAs($reader)->post(route('posts.comments.store', $post), ['body' => 'Takipçi yorumu'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('comments', ['post_id' => $post->id, 'body' => 'Takipçi yorumu']);
        $this->assertDatabaseMissing('comments', ['post_id' => $post->id, 'body' => 'Kapalıyken yorum']);
    }

    public function test_default_home_feed_keeps_recent_short_posts_from_other_authors_on_first_page(): void
    {
        $viewer = User::factory()->create();
        $otherAuthor = User::factory()->create();
        $channel = Channel::create(['name' => 'Akış', 'slug' => 'akis-kronolojik', 'is_active' => true]);

        // Ten older long articles used to fill the entire first page.
        for ($i = 0; $i < 10; $i++) {
            $older = $this->makePost($viewer, $channel, 'Uzun yazı '.$i, now()->subDays(2)->subMinutes($i));
            $older->update(['body' => json_encode(['blocks' => [['type' => 'paragraph', 'data' => ['text' => str_repeat('Uzun içerik. ', 150)]]]])]);
        }

        $recent = $this->makePost($otherAuthor, $channel, 'Başka üyeden yeni kısa gönderi', now()->subMinute());
        $draft = $this->makePost($otherAuthor, $channel, 'Yayınlanmamış gönderi', now());
        $draft->update(['is_published' => false]);

        $guest = $this->get(route('posts.index'))->assertOk();
        $this->assertSame($recent->id, $guest->viewData('posts')->first()->id);

        $home = $this->actingAs($viewer)->get(route('posts.index'))->assertOk();
        $this->assertSame($recent->id, $home->viewData('posts')->first()->id);
        $this->assertNotContains($draft->id, $home->viewData('posts')->pluck('id')->all());

        $explicit = $this->get(route('posts.index', ['sort' => 'latest']))->assertOk();
        $this->assertSame($home->viewData('posts')->pluck('id')->all(), $explicit->viewData('posts')->pluck('id')->all());
    }

    public function test_feed_settings_filter_and_order_the_home_feed(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create();
        $news = Channel::create(['name' => 'Haber', 'slug' => 'haber', 'is_active' => true]);
        $sport = Channel::create(['name' => 'Spor', 'slug' => 'spor', 'is_active' => true]);
        $quiet = $this->makePost($author, $news, 'Sakin bir yazı', now()->subMinutes(5));
        $crypto = $this->makePost($author, $news, 'Kripto paralar yine düştü', now()->subMinutes(10));
        $match = $this->makePost($author, $sport, 'Dünkü maçın özeti', now()->subMinutes(20));
        PostReaction::create(['post_id' => $match->id, 'user_id' => $viewer->id, 'type' => PostReaction::LIKE]);

        $this->actingAs($viewer)->patch(route('settings.feed.update'), [
            'feed_default' => 'popular',
            'muted_words' => "kripto,\n  burç ,KRİPTO, %_",
            'muted_channels' => [$sport->id],
            'show_adult_content' => '1',
        ])->assertSessionHasNoErrors();

        $viewer->refresh();
        $this->assertSame('popular', $viewer->feed_default);
        $this->assertSame(['kripto', 'burç', 'KRİPTO'], $viewer->muted_words);
        $this->assertSame([$sport->id], $viewer->muted_channels);
        $this->assertTrue($viewer->show_adult_content);

        $home = $this->actingAs($viewer)->get(route('posts.index'))->assertOk();
        $this->assertSame([$quiet->id], collect($home->viewData('posts')->items())->pluck('id')->all());
        $home->assertSee($quiet->title)->assertDontSee($crypto->title)->assertDontSee($match->title);
        $this->assertSame('popular', $home->viewData('sort'));

        // aramada filtre uygulanmaz; açık sıralama varsayılanı geçersiz kılar
        $this->actingAs($viewer)->get(route('posts.index', ['q' => 'Kripto']))->assertOk()->assertSee($crypto->title);
        $this->assertSame('latest', $this->actingAs($viewer)->get(route('posts.index', ['sort' => 'latest']))->viewData('sort'));

        // Abonelikler varsayılanı ana sayfayı takip akışına götürür, "Yeni" bağlantısı götürmez
        $viewer->forceFill(['feed_default' => 'following'])->save();
        $this->actingAs($viewer)->get(route('posts.index'))->assertRedirect(route('community.following'));
        $this->actingAs($viewer)->get(route('posts.index', ['sort' => 'latest']))->assertOk();

        // boş bırakınca hepsi temizlenir
        $this->actingAs($viewer)->patch(route('settings.feed.update'), ['feed_default' => 'latest', 'muted_words' => '', 'show_adult_content' => '0'])->assertSessionHasNoErrors();
        $viewer->refresh();
        $this->assertNull($viewer->feed_default);
        $this->assertNull($viewer->muted_words);
        $this->assertNull($viewer->muted_channels);
        $this->assertFalse($viewer->show_adult_content);
    }

    public function test_muted_words_are_cleaned(): void
    {
        $this->assertSame(['kripto', 'burç'], FeedFilters::parseWords("kripto, burç\n\nKripto ,%, ".str_repeat('a', 41)));
    }

    public function test_appearance_theme_for_everyone_and_accent_for_pro(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('settings.appearance.update'), ['theme' => 'dark'])->assertSessionHasNoErrors();
        $this->assertSame('dark', $user->fresh()->theme);
        $this->actingAs($user)->get(route('posts.index'))->assertSee('data-tema-kayit="dark"', false);

        $this->actingAs($user)->patch(route('settings.appearance.update'), ['accent' => 'mor'])->assertSessionHasErrors('accent');
        $this->assertNull($user->fresh()->accent);

        // üst menüdeki tema düğmesi JSON ile yazar
        $this->actingAs($user)->patchJson(route('settings.appearance.update'), ['theme' => 'light'])->assertOk()->assertJson(['theme' => 'light']);

        $user->forceFill(['pro_until' => now()->addMonth()])->save();
        $this->actingAs($user)->patch(route('settings.appearance.update'), ['accent' => 'mor'])->assertSessionHasNoErrors();
        $this->assertSame('mor', $user->fresh()->accent);
        $this->actingAs($user)->get(route('posts.index'))->assertSee('data-vurgu="mor"', false)->assertSee('id="r6-vurgu"', false);

        // Pro bitince renk kayıtlı kalır ama uygulanmaz
        $user->forceFill(['pro_until' => now()->subDay()])->save();
        $this->actingAs($user)->get(route('posts.index'))->assertDontSee('data-vurgu=', false);
    }

    public function test_pro_request_payment_code_cancel_and_approval(): void
    {
        config(['redesign.pro.prices' => ['monthly' => 49, 'yearly' => 490], 'redesign.pro.bank' => ['name' => 'Ografi', 'bank' => 'Deneme Bankası', 'iban' => 'TR00 0000 0000 0000 0000 0000 00']]);
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post(route('settings.pro.subscribe'), ['plan' => 'monthly', 'payer_name' => 'Ayşe Y.'])->assertRedirect(route('settings.section', 'pro'));
        $pending = $user->proSubscriptions()->sole();
        $this->assertSame(ProSubscription::STATUS_PENDING, $pending->status);
        $this->assertSame('49.00', $pending->amount);
        $this->assertMatchesRegularExpression('/^PRO-[A-Z0-9]{6}$/', $pending->reference);
        $this->actingAs($user)->get(route('settings.section', 'pro'))->assertOk()->assertSee($pending->reference)->assertSee('TR00 0000');

        // ikinci istek yeni talep açmaz, planı değiştirir
        $this->actingAs($user)->post(route('settings.pro.subscribe'), ['plan' => 'yearly']);
        $this->assertSame(1, $user->proSubscriptions()->count());
        $this->assertSame('490.00', $pending->fresh()->amount);

        // başkasının talebi iptal edilemez
        $this->actingAs($other)->delete(route('settings.pro.cancel', $pending))->assertNotFound();
        $this->actingAs($user)->delete(route('settings.pro.cancel', $pending))->assertSessionHasNoErrors();
        $this->assertSame(ProSubscription::STATUS_CANCELLED, $pending->fresh()->status);

        // yönetici onayı: süre başlar; süre bitmemişse ucuna eklenir
        $this->actingAs($user)->post(route('settings.pro.subscribe'), ['plan' => 'monthly']);
        $second = $user->proSubscriptions()->where('status', ProSubscription::STATUS_PENDING)->sole();
        $second->approve($other);
        $user->refresh();
        $this->assertTrue($user->isPro());
        $this->assertTrue($user->pro_until->between(now()->addMonth()->subMinute(), now()->addMonth()->addMinute()));

        $this->actingAs($user)->post(route('settings.pro.subscribe'), ['plan' => 'yearly']);
        $third = $user->proSubscriptions()->where('status', ProSubscription::STATUS_PENDING)->sole();
        $third->approve();
        $this->assertTrue($user->fresh()->pro_until->between(now()->addMonth()->addYear()->subMinute(), now()->addMonth()->addYear()->addMinute()));

        $this->actingAs($user)->get(route('settings.section', 'pro'))->assertOk()->assertSee('Pro üyesin')->assertSee('Onaylandı');
    }

    public function test_pro_reader_sees_badge_and_no_ads(): void
    {
        [$author, $post] = $this->authorWithPost();
        $reader = User::factory()->create();

        // A real deliverable placement is required; there is no default empty ad box.
        \App\Models\Advertisement::create([
            'user_id' => $author->id,
            'advertiser_company_name' => 'Test company',
            'title' => 'Test sidebar campaign',
            'description' => 'Test advertisement',
            'target_url' => 'https://example.com',
            'status' => 'approved',
            'billing_type' => 'free',
            'payment_status' => 'pending',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'show_in_sidebar_widget' => true,
        ]);
        $this->actingAs($reader)->get(route('posts.index'))->assertOk()->assertSee('sidebar-ad-widget', false)->assertDontSee('class="pro-r"', false);

        $author->forceFill(['pro_until' => now()->addMonth()])->save();
        $reader->forceFill(['pro_until' => now()->addMonth()])->save();
        $this->actingAs($reader)->get(route('posts.index'))->assertOk()->assertDontSee('sidebar-ad-widget', false)->assertSee('class="pro-r"', false);
        $this->get(route('profiles.show', $author->username))->assertOk()->assertSee('class="pro-r"', false);
    }

    public function test_admin_sees_pro_requests(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create(['is_admin' => false]);
        $user->proSubscriptions()->create(['plan' => 'monthly', 'amount' => 49, 'currency' => 'TRY', 'method' => 'havale', 'status' => 'pending', 'reference' => 'PRO-ABC123']);

        $this->actingAs($admin)->get('/admin/pro-subscriptions')->assertOk()->assertSee('PRO-ABC123');
        $this->actingAs($user)->get('/admin/pro-subscriptions')->assertForbidden();
    }

    /** @return array{0: User, 1: Post} */
    private function authorWithPost(): array
    {
        $author = User::factory()->create(['username' => 'yazar-'.uniqid()]);
        $channel = Channel::create(['name' => 'Yerel Haber', 'slug' => 'yerel-haber', 'is_active' => true]);

        return [$author, $this->makePost($author, $channel, 'Karadeniz’de yeni dönem', now()->subHour())];
    }

    private function makePost(User $author, Channel $channel, string $title, $publishedAt): Post
    {
        return Post::create([
            'user_id' => $author->id,
            'channel_id' => $channel->id,
            'title' => $title,
            'slug' => \Illuminate\Support\Str::slug($title).'-'.uniqid(),
            'excerpt' => $title.' hakkında kısa özet.',
            'body' => json_encode(['blocks' => [['type' => 'paragraph', 'data' => ['text' => $title]]]]),
            'is_published' => true,
            'published_at' => $publishedAt,
        ]);
    }
}
