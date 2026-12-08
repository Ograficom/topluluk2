<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Collectible;
use App\Models\Comment;
use App\Models\CommentReaction;
use App\Models\Post;
use App\Models\PostReaction;
use App\Models\User;
use App\Models\UserCollectible;
use App\Services\CollectibleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Koleksiyon (dtf.ru/collectibles gibi): katalog, yıl ve seri rozetleri, ayın yazarları ve yorumcuları, sayfa,
 * profildeki rozet satırı, panel ve gece komutu.
 */
class CollectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['redesign.enabled' => true]);
        // Sıralamalar biten aylara bakar: saat Aralık 2026'nın başında tutulur.
        $this->travelTo(Carbon::parse('2026-12-05 12:00:00', 'Europe/Istanbul'));
    }

    public function test_catalogue_starts_with_fifteen_badges_and_their_images(): void
    {
        $keys = Collectible::query()->ordered()->pluck('key')->all();

        $this->assertSame([
            'ayin-yazari', 'ilk-10-yazar', 'ilk-20-yazar', 'ayin-yorumcusu', 'ilk-10-yorumcu', 'ilk-20-yorumcu',
            'seri-365', 'seri-200', 'seri-100', 'seri-30', 'seri-10', 'seri-5', 'yil-10', 'yil-5', 'yil-1',
        ], $keys);
        foreach (Collectible::all() as $collectible) {
            $this->assertSame('koleksiyon/'.$collectible->key.'.png', $collectible->image);
            $this->assertFileExists(resource_path('koleksiyon/'.$collectible->key.'.png'));
        }
    }

    public function test_years_and_streaks_are_given_once(): void
    {
        $user = User::factory()->create(['created_at' => now()->subYear()->subDay()]);
        $newcomer = User::factory()->create(['created_at' => now()->subMonth()]);
        // 6 ardışık gün, sonra bir boşluk ve 2 gün: en uzun seri 6.
        $days = ['2026-11-20', '2026-11-21', '2026-11-22', '2026-11-23', '2026-11-24', '2026-11-25', '2026-11-28', '2026-11-29'];
        foreach ($days as $day) {
            DB::table('task_activity_days')->insert(['user_id' => $user->id, 'activity' => 'login_streak', 'day' => $day, 'created_at' => now()]);
        }

        $service = app(CollectibleService::class);
        $this->assertSame(6, $service->bestStreak($user));
        $this->assertSame(['seri-5', 'yil-1'], $service->checkUser($user)->pluck('key')->sort()->values()->all());
        $this->assertCount(0, $service->checkUser($user));
        $this->assertCount(0, $service->checkUser($newcomer));
        $this->assertSame(2, UserCollectible::query()->where('user_id', $user->id)->count());
        $this->assertTrue($user->notifications()->get()->contains(fn ($n) => ($n->data['title'] ?? '') === '2 yeni rozet'));
    }

    public function test_category_streak_is_awarded_after_ten_consecutive_public_posts(): void
    {
        $user = User::factory()->create(['created_at' => now()->subMonth()]);
        $a = Channel::create(['name' => 'Bilim', 'slug' => 'bilim', 'is_active' => true]);
        $b = Channel::create(['name' => 'Tarih', 'slug' => 'tarih', 'is_active' => true]);
        $badge = Collectible::create(['name' => 'Kategori serisi', 'rule' => 'category_streak', 'threshold' => 2, 'is_active' => true]);
        $this->assertSame(10, $badge->fresh()->threshold);
        $number = 0;
        $publish = function (Channel $channel, array $overrides = []) use ($user, &$number): Post {
            $number++;
            return Post::create(array_merge([
                'user_id' => $user->id, 'channel_id' => $channel->id,
                'title' => 'Seri '.$number, 'slug' => 'kategori-serisi-'.$number,
                'body' => 'İçerik', 'excerpt' => 'Özet', 'audience' => 'public',
                'is_published' => true, 'is_spam' => false, 'published_at' => now(),
            ], $overrides));
        };

        for ($i = 0; $i < 9; $i++) {
            $publish($a);
        }
        $this->assertCount(0, $badge->owners);
        $publish($b);
        for ($i = 0; $i < 9; $i++) {
            $publish($a);
        }
        $publish($a, ['is_published' => false]);
        $publish($a, ['is_spam' => true]);
        $publish($a, ['audience' => 'friends']);
        $publish($a, ['published_at' => now()->addDay()]);
        $this->assertSame(0, $badge->owners()->count());
        $publish($a);
        $this->assertSame(1, $badge->owners()->where('user_id', $user->id)->count());
        $publish($a);
        $this->assertSame(1, $badge->owners()->count());

        $laterBadge = Collectible::create(['name' => 'Yeni kategori rozeti', 'rule' => 'category_streak', 'is_active' => true]);
        app(CollectibleService::class)->sweep();
        $this->assertSame(1, $laterBadge->owners()->where('user_id', $user->id)->count());
    }

    public function test_the_first_visit_of_the_day_gives_the_badges(): void
    {
        $user = User::factory()->create(['created_at' => now()->subYears(5)->subDay()]);

        $this->actingAs($user)->get('/')->assertOk();

        $this->assertSame(['yil-1', 'yil-5'], $this->owned($user));
    }

    public function test_month_rankings_give_one_badge_each_and_only_once(): void
    {
        [$first, $second, $third, $commenter] = User::factory()->count(4)->create()->all();
        $readers = User::factory()->count(3)->create();
        $channel = Channel::create(['name' => 'Haber', 'slug' => 'haber', 'is_active' => true]);
        $postOf = fn (User $user) => Post::create([
            'user_id' => $user->id, 'channel_id' => $channel->id, 'title' => 'Yazı '.$user->id, 'slug' => 'yazi-'.$user->id, 'excerpt' => 'Kısa özet',
            'body' => json_encode(['blocks' => []]), 'is_published' => true, 'published_at' => now()->subMonth(),
        ]);
        $november = '2026-11-15 10:00:00';
        $react = function (Post $post, User $by, string $at, string $type = PostReaction::LIKE): void {
            $reaction = PostReaction::create(['post_id' => $post->id, 'user_id' => $by->id, 'type' => $type, 'emoji' => '❤️']);
            DB::table('post_reactions')->where('id', $reaction->id)->update(['created_at' => $at]);
        };

        $firstPost = $postOf($first);
        $secondPost = $postOf($second);
        $thirdPost = $postOf($third);
        foreach ($readers as $reader) {
            $react($firstPost, $reader, $november);
        }
        $react($secondPost, $readers[0], $november);
        $react($secondPost, $readers[1], $november);
        $react($thirdPost, $readers[0], $november);
        $react($thirdPost, $third, $november);                                   // kendi tepkisi sayılmaz
        $react($thirdPost, $readers[1], $november, PostReaction::DISLIKE);      // beğenmeme sayılmaz
        $react($thirdPost, $readers[2], '2026-12-01 10:00:00');                  // aralıkta, sayılmaz

        $comment = Comment::create(['post_id' => $firstPost->id, 'user_id' => $commenter->id, 'body' => 'Güzel yazı']);
        foreach ([$readers[0], $readers[1]] as $reader) {
            $reaction = CommentReaction::create(['comment_id' => $comment->id, 'user_id' => $reader->id, 'emoji' => '❤️']);
            DB::table('comment_reactions')->where('id', $reaction->id)->update(['created_at' => $november]);
        }

        $service = app(CollectibleService::class);
        $this->assertSame([$first->id => 3, $second->id => 2, $third->id => 1], $service->authorRanking(
            Carbon::parse('2026-11-01', 'Europe/Istanbul')->utc(), Carbon::parse('2026-12-01', 'Europe/Istanbul')->utc(), 20)->all());

        $this->assertSame(0, $service->awardMonth('2026-12'));                   // ay bitmedi
        $this->assertSame(4, $service->awardMonth('2026-11'));
        $this->assertSame(0, $service->awardMonth('2026-11'));                   // ikinci kez verilmez

        $this->assertSame(['ayin-yazari'], $this->owned($first));
        $this->assertSame(['ilk-10-yazar'], $this->owned($second));
        $this->assertSame(['ilk-10-yazar'], $this->owned($third));
        $this->assertSame(['ayin-yorumcusu'], $this->owned($commenter));
        $this->assertSame(3, UserCollectible::query()->where('user_id', $third->id)->value('rank'));
        $this->assertSame('2026-11', UserCollectible::query()->where('user_id', $first->id)->value('period'));
    }

    public function test_collection_page_for_guests_members_and_profiles(): void
    {
        $user = User::factory()->create(['username' => 'koleksiyoncu', 'full_name' => 'Koleksiyoncu Üye']);
        $this->give($user, 'yil-1');

        $this->get(route('collection.index'))
            ->assertOk()
            ->assertSee('Başarılar')
            ->assertSee('Ayın yazarı')
            ->assertSee('365 günlük seri')
            ->assertSee('id="r6BadgeData"', false)
            ->assertDontSee('kol-o soluk', false);

        // 5 Aralık 2026'dan beri (9026d328) kişisel koleksiyon sayfası yalnız kazanılan rozetleri gösterir; sayaç hepsini sayar.
        $mine = $this->actingAs($user)->get(route('collection.index'))->assertOk();
        $mine->assertSee('1 / 15')->assertSee('1 rozet kazandın.');
        $this->assertSame(1, substr_count($mine->getContent(), 'class="kol-o"'));
        $this->assertSame(0, substr_count($mine->getContent(), 'kol-o soluk'));

        $other = User::factory()->create();
        $page = $this->actingAs($other)->get(route('collection.user', $user))->assertOk()->assertSee('Koleksiyoncu Üye');
        preg_match('~<script type="application/json" id="r6BadgeData">(.*?)</script>~s', $page->getContent(), $match);
        $dialog = collect(json_decode($match[1] ?? '[]', true));
        $this->assertCount(1, $dialog);
        $this->assertStringEndsWith('tarihinde kazandı.', $dialog->firstWhere('name', '1 yıl')['description']);
        $this->assertSame(\Illuminate\Support\Facades\Storage::disk('public')->url('koleksiyon/yil-1.png'), $dialog->firstWhere('name', '1 yıl')['image']);

        $other->blockedUsers()->attach($user->id);
        $this->get(route('collection.user', $user))->assertNotFound();
        $this->get('/@yok-boyle-biri/koleksiyon')->assertNotFound();
    }

    public function test_profile_shows_earned_badges_and_the_collection_link(): void
    {
        $user = User::factory()->create(['username' => 'rozetli']);
        $this->give($user, 'seri-5');

        // Profil en çok dört rozet gösterir; koleksiyon bağlantısı yalnız fazlası olunca "+N" olarak çıkar (2b77079f, 3f7cc5f8).
        $this->get(route('profiles.show', 'rozetli'))
            ->assertOk()
            ->assertSee('koleksiyon/seri-5.png', false)
            ->assertSee('5 günlük seri')
            ->assertDontSee('href="'.route('collection.user', $user).'"', false)
            ->assertSee('id="r6BadgeDialog"', false);

        foreach (['seri-10', 'seri-30', 'yil-1', 'yil-5'] as $key) {
            $this->give($user, $key);
        }
        $this->get(route('profiles.show', 'rozetli'))
            ->assertOk()
            ->assertSee('href="'.route('collection.user', $user).'"', false)
            ->assertSee('+1</a>', false);
    }

    public function test_admin_page_and_nightly_command(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/collectibles')->assertOk()->assertSee('Ayın yazarı');
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get('/admin/collectibles')->assertForbidden();

        User::factory()->create(['created_at' => now()->subYears(10)->subDay()]);
        $this->artisan('koleksiyon:dagit', ['--ay' => '2026-13'])->assertExitCode(2);
        $this->artisan('koleksiyon:dagit')->assertExitCode(0);
        $this->assertSame(3, UserCollectible::query()->whereIn('collectible_id', Collectible::query()->where('rule', 'years')->select('id'))->count());
    }

    private function give(User $user, string $key): void
    {
        app(CollectibleService::class)->give($user, Collectible::query()->where('key', $key)->firstOrFail());
    }

    /** @return array<int, string> */
    private function owned(User $user): array
    {
        return Collectible::query()
            ->whereIn('id', UserCollectible::query()->where('user_id', $user->id)->select('collectible_id'))
            ->orderBy('key')->pluck('key')->all();
    }
}
