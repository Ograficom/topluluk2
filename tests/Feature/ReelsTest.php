<?php

namespace Tests\Feature;

use App\Filament\Pages\ReelManagement;
use App\Models\Post;
use App\Models\Reel;
use App\Models\ReelSource;
use App\Models\User;
use App\Services\ReelImporter;
use App\Support\ReelLink;
use App\Support\SchemaFeatures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Sleep;
use Livewire\Livewire;
use Tests\TestCase;

class ReelsTest extends TestCase
{
    use RefreshDatabase;

    private const CHANNEL = 'UCabcdefghijklmnopqrstuv';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Sleep::fake();
    }

    private function makePost(array $attributes = []): Post
    {
        static $n = 0;
        $n++;

        return Post::query()->create($attributes + [
            'user_id' => User::factory()->create()->id, 'title' => 'Videolu yazı '.$n, 'slug' => 'videolu-yazi-'.$n, 'excerpt' => 'özet', 'body' => '{"blocks":[]}',
            'is_published' => true, 'published_at' => now()->subHour(),
        ]);
    }

    private function youtubeFeed(string ...$ids): string
    {
        $entries = implode('', array_map(fn ($id) => '<entry><yt:videoId>'.$id.'</yt:videoId><title>Kısa &amp; öz '.$id.'</title><author><name>Örnek Kanal</name></author><published>2026-12-20T10:00:00+00:00</published></entry>', $ids));

        return '<?xml version="1.0" encoding="UTF-8"?><feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns="http://www.w3.org/2005/Atom">'.$entries.'</feed>';
    }

    public function test_links_are_recognised_and_other_hosts_are_rejected(): void
    {
        foreach ([
            'https://www.youtube.com/shorts/abcdefghijk?feature=share' => ['youtube', 'abcdefghijk'],
            'https://youtu.be/abcdefghijk' => ['youtube', 'abcdefghijk'],
            'https://m.youtube.com/watch?v=abcdefghijk' => ['youtube', 'abcdefghijk'],
            'https://www.instagram.com/biri/reel/DAbc_12-x/' => ['instagram', 'DAbc_12-x'],
            'https://www.tiktok.com/@biri.1/video/7080213458555737986?x=1' => ['tiktok', '7080213458555737986'],
            'https://twitter.com/biri/status/1790000000000000000' => ['x', '1790000000000000000'],
            'https://www.facebook.com/reel/123456789012' => ['facebook', '123456789012'],
            'https://www.facebook.com/watch/?v=123456789012' => ['facebook', '123456789012'],
        ] as $url => [$platform, $id]) {
            $link = ReelLink::parse($url);
            $this->assertSame([$platform, $id], [$link['platform'] ?? null, $link['id'] ?? null], $url);
        }
        foreach (['https://youtube.com.kotu.site/shorts/abcdefghijk', 'http://127.0.0.1/shorts/abcdefghijk', 'javascript:alert(1)', 'https://www.instagram.com/biri/', ''] as $url) {
            $this->assertNull(ReelLink::parse($url), $url);
        }
        $this->assertSame(self::CHANNEL, ReelImporter::normalizeHandle('youtube', 'https://www.youtube.com/channel/'.self::CHANNEL));
        $this->assertSame('@kanal', ReelImporter::normalizeHandle('youtube', 'https://www.youtube.com/@kanal/shorts'));
        $this->assertSame('biri', ReelImporter::normalizeHandle('instagram', '@biri'));
        $this->assertNull(ReelImporter::normalizeHandle('instagram', 'https://www.youtube.com/@kanal'));
        $this->assertNull(ReelImporter::normalizeHandle('instagram', 'biri){id}'));
    }

    public function test_feed_mixes_site_videos_with_imported_reels_and_hides_restricted_posts(): void
    {
        $this->makePost(['title' => 'Yüklenen video', 'video_path' => 'posts/videos/a.mp4']);
        $this->makePost(['title' => 'YouTube yazısı', 'video_url' => 'https://youtu.be/abcdefghijk']);
        $this->makePost(['title' => 'Gömülü video', 'body' => json_encode(['blocks' => [['type' => 'embed', 'data' => ['source' => 'https://www.tiktok.com/@a/video/7080213458555737986']]]], JSON_UNESCAPED_SLASHES)]);
        $this->makePost(['title' => 'Videosuz yazı']);
        $this->makePost(['title' => 'Yetişkin video', 'video_path' => 'posts/videos/b.mp4', 'is_adult' => true]);
        $this->makePost(['title' => 'Taslak video', 'video_path' => 'posts/videos/c.mp4', 'is_published' => false]);
        $this->makePost(['title' => 'Arkadaşlara video', 'video_path' => 'posts/videos/d.mp4'])->forceFill(['audience' => 'friends'])->save();
        $this->makePost(['title' => 'Pro video', 'video_path' => 'posts/videos/e.mp4'])->forceFill(['is_pro_only' => true])->save();
        Reel::query()->create(['platform' => 'instagram', 'external_id' => 'DAbc123', 'url' => 'https://www.instagram.com/reel/DAbc123/', 'title' => 'Dışarıdan reels', 'published_at' => now()]);
        Reel::query()->create(['platform' => 'instagram', 'external_id' => 'DGizli', 'url' => 'https://www.instagram.com/reel/DGizli/', 'title' => 'Gizli reels', 'published_at' => now(), 'is_active' => false]);

        $response = $this->get('/reels')->assertOk()
            ->assertSeeInOrder(['Dışarıdan reels'])->assertSee('Yüklenen video')->assertSee('YouTube yazısı')->assertSee('Gömülü video')
            ->assertSee('youtube-nocookie.com/embed/abcdefghijk', false)->assertSee('tiktok.com/player/v1/7080213458555737986', false);
        // Kenar kutuları yazı başlıklarını ayrıca listeler; yalnız akışın kendisine bakılır.
        $html = $this->getJson('/reels')->assertOk()->json('html');
        foreach (['Videosuz yazı', 'Yetişkin video', 'Taslak video', 'Arkadaşlara video', 'Pro video', 'Gizli reels'] as $hidden) $this->assertStringNotContainsString($hidden, $html);
        $this->assertSame(4, substr_count($response->getContent(), 'data-reel="'));
    }

    public function test_likes_and_follow_state_are_shown_to_the_viewer(): void
    {
        $post = $this->makePost(['video_path' => 'posts/videos/a.mp4']);
        $viewer = User::factory()->create();
        $this->getJson('/reels')->assertOk()->assertJsonPath('html', fn (string $html) => str_contains($html, 'Tepki vermek için giriş yap') && ! str_contains($html, 'Tepki ver"'));
        $this->actingAs($viewer)->postJson(route('posts.reactions.store', ['post' => $post, 'type' => 'like']))->assertOk()->assertJson(['reaction' => 'like', 'likes' => 1]);
        $viewer->following()->attach($post->user_id);
        $html = $this->getJson('/reels')->assertOk()->json('html');
        $this->assertMatchesRegularExpression('/data-r6-benim="'.preg_quote(\App\Support\Reactions::display(null), '/').'"/u', $html);
        $this->assertStringContainsString('<span class="say">1</span>', $html);
        $this->assertStringContainsString('Abonesin</span>', $html);
    }

    public function test_imported_reels_show_the_chosen_ografi_profile(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'username' => 'yonetici']);
        $member = User::factory()->create(['username' => 'secilen', 'name' => 'Seçilen Üye']);
        $source = ReelSource::query()->create(['platform' => 'youtube', 'handle' => '@kanal']);
        Reel::query()->create(['reel_source_id' => $source->id, 'platform' => 'youtube', 'external_id' => 'aaaaaaaaaaa', 'url' => 'https://www.youtube.com/watch?v=aaaaaaaaaaa', 'title' => 'Kanal videosu', 'author_name' => 'kanal adı', 'published_at' => now()]);
        $this->assertStringContainsString('kanal adı', $this->getJson('/reels')->json('html'));

        $this->actingAs($admin);
        Livewire::test(ReelManagement::class)->assertSet('profile', 'yonetici')
            ->set('sourceProfiles.'.$source->id, 'yok-boyle-biri')->call('saveProfile', $source->id)->assertHasErrors('sourceProfiles.'.$source->id)
            ->set('sourceProfiles.'.$source->id, '@secilen')->call('saveProfile', $source->id)->assertHasNoErrors();
        $html = $this->getJson('/reels')->json('html');
        foreach ([e($member->displayName()), '@secilen', route('profiles.show', $member), route('users.follow', $member), 'YouTube üzerinde aç'] as $text) $this->assertStringContainsString($text, $html);
        $this->assertStringNotContainsString('kanal adı', $html);

        $member->delete();
        $this->assertStringContainsString('kanal adı', $this->getJson('/reels')->assertOk()->json('html'));
    }

    public function test_imported_reels_default_to_the_official_profile_and_find_their_channel(): void
    {
        foreach ([['Tarih', 'tarih'], ['Türk Tarihi', 'turk-tarihi']] as [$name, $slug]) \App\Models\Channel::query()->create(['name' => $name, 'slug' => $slug, 'is_active' => true]);
        User::factory()->create(['username' => 'ografi']);
        $source = ReelSource::query()->create(['platform' => 'youtube', 'handle' => '@ograficom']);
        foreach (['Hançer #Göktaşı #TARİH' => 'Tarih', 'Boylar #TürkTarihi #Tarih' => 'Türk Tarihi', 'Etiketsiz' => '@ografi'] as $title => $place) {
            Reel::query()->delete();
            Reel::query()->create(['reel_source_id' => $source->id, 'platform' => 'youtube', 'external_id' => 'aaaaaaaaaaa', 'url' => 'https://www.youtube.com/watch?v=aaaaaaaaaaa', 'title' => $title, 'author_name' => 'kanal adı', 'published_at' => now()]);
            $html = $this->getJson('/reels')->json('html');
            $this->assertStringContainsString('<span class="reel-yer">'.$place.'</span>', $html);
            $this->assertStringContainsString('/@ografi"', $html);
        }
    }

    public function test_pagination_has_no_gaps_and_a_shared_reel_opens_first(): void
    {
        foreach (range(1, 11) as $i) Reel::query()->create(['platform' => 'x', 'external_id' => (string) (100000 + $i), 'url' => 'https://x.com/i/status/'.(100000 + $i), 'title' => 'R'.$i, 'published_at' => now()->subMinutes($i)]);

        $first = $this->get('/reels')->assertOk()->getContent();
        $second = $this->getJson('/reels?sayfa=2')->assertOk()->assertJson(['more' => false])->json('html');
        preg_match_all('/data-reel="(reel-\d+)"/', $first.$second, $keys);
        $this->assertCount(11, array_unique($keys[1]));

        $last = Reel::query()->where('title', 'R11')->value('id');
        preg_match('/data-reel="(reel-\d+)"/', $this->get('/reels?r=reel-'.$last)->assertOk()->getContent(), $opened);
        $this->assertSame('reel-'.$last, $opened[1]);
        $this->get('/reels?r=bozuk')->assertOk();
    }

    public function test_youtube_channel_is_imported_once_and_hidden_reels_stay_hidden(): void
    {
        Http::fake([
            'www.youtube.com/@kanal' => Http::response('<script>{"x":"/channel/UCzzzzzzzzzzzzzzzzzzzzzz","externalId":"'.self::CHANNEL.'"}</script>'),
            'www.youtube.com/feeds/videos.xml*' => Http::sequence()->push($this->youtubeFeed('aaaaaaaaaaa', 'bbbbbbbbbbb'))->push($this->youtubeFeed('ccccccccccc', 'aaaaaaaaaaa')),
        ]);
        $source = ReelSource::query()->create(['platform' => 'youtube', 'handle' => '@kanal']);
        $importer = app(ReelImporter::class);

        $this->assertSame(2, $importer->fetchSource($source));
        Http::assertSent(fn ($request) => ($request->data()['playlist_id'] ?? null) === 'UUSH'.substr(self::CHANNEL, 2));
        $this->assertSame('Kısa & öz aaaaaaaaaaa', Reel::query()->where('external_id', 'aaaaaaaaaaa')->value('title'));
        Reel::query()->where('external_id', 'aaaaaaaaaaa')->update(['is_active' => false]);
        $this->artisan('reels:fetch')->assertSuccessful();
        $this->assertSame(3, Reel::query()->count());
        $this->assertFalse(Reel::query()->where('external_id', 'aaaaaaaaaaa')->first()->is_active);
    }

    public function test_youtube_consent_page_is_declined_and_the_channel_id_can_be_entered_by_hand(): void
    {
        Http::fake([
            'www.youtube.com/@Kanal' => fn ($request) => $request->hasHeader('Cookie', 'SOCS=CAI')
                ? Http::response('', 303, ['Location' => '/@kanal'])
                : Http::response('', 302, ['Location' => 'https://consent.youtube.com/m?continue=x']),
            'www.youtube.com/@kanal' => Http::response('<link rel="canonical" href="https://www.youtube.com/channel/'.self::CHANNEL.'">'),
            'www.youtube.com/@engelli' => Http::response('', 302, ['Location' => 'https://consent.youtube.com/m?continue=x']),
            'www.youtube.com/feeds/videos.xml*' => Http::response($this->youtubeFeed('aaaaaaaaaaa')),
        ]);
        $source = ReelSource::query()->create(['platform' => 'youtube', 'handle' => '@Kanal']);
        app(ReelImporter::class)->fetchSource($source);
        $this->assertSame(self::CHANNEL, $source->fresh()->external_id);

        $blocked = ReelSource::query()->create(['platform' => 'youtube', 'handle' => '@engelli']);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'username' => 'yonetici']));
        Livewire::test(ReelManagement::class)->call('refreshSource', $blocked->id)->assertSee('Kanal kimliği</span>', false)
            ->set('channelIds.'.$blocked->id, 'yanlış')->call('saveChannelId', $blocked->id)->assertHasErrors('channelIds.'.$blocked->id)
            ->set('channelIds.'.$blocked->id, self::CHANNEL)->call('saveChannelId', $blocked->id)->assertHasNoErrors()->assertDontSee('Kanal kimliği</span>', false);
        $this->assertNull($blocked->fresh()->last_error);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'consent.youtube.com'));
    }

    public function test_youtube_feed_is_retried_and_an_api_key_bypasses_outages(): void
    {
        Http::fake([
            'www.youtube.com/feeds/videos.xml*' => Http::sequence()->push('', 503)->push($this->youtubeFeed('aaaaaaaaaaa'))->whenEmpty(Http::response('', 503)),
            'www.googleapis.com/youtube/v3/channels*' => Http::response(['items' => [['id' => self::CHANNEL]]]),
            'www.googleapis.com/youtube/v3/playlistItems*' => Http::response(['items' => [[
                'snippet' => ['title' => 'API videosu', 'channelTitle' => 'Kanal', 'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/bbbbbbbbbbb/hqdefault.jpg']]],
                'contentDetails' => ['videoId' => 'bbbbbbbbbbb', 'videoPublishedAt' => '2026-12-20T10:00:00Z'],
            ]]]),
        ]);
        $source = ReelSource::query()->create(['platform' => 'youtube', 'handle' => self::CHANNEL]);
        $this->assertSame(1, app(ReelImporter::class)->fetchSource($source));
        try {
            app(ReelImporter::class)->fetchSource($source);
            $this->fail('503 bekleniyordu.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('HTTP 503', $exception->getMessage());
        }

        $failing = ReelSource::query()->create(['platform' => 'youtube', 'handle' => '@kanal', 'last_error' => 'x']);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'username' => 'yonetici']));
        Livewire::test(ReelManagement::class)->assertSee('YouTube API anahtarı')
            ->set('newTokens.'.$failing->id, 'AIzaGizli')->call('saveToken', $failing->id)->assertHasNoErrors()->assertDontSee('AIzaGizli');
        $this->assertSame('API videosu', Reel::query()->where('external_id', 'bbbbbbbbbbb')->value('title'));
        Http::assertSent(fn ($request) => ($request->data()['forHandle'] ?? null) === '@kanal' && $request->hasHeader('X-Goog-Api-Key', 'AIzaGizli') && ! str_contains($request->url(), 'AIza'));
    }

    public function test_instagram_reads_own_and_other_business_accounts(): void
    {
        $media = [
            ['id' => '1', 'media_type' => 'VIDEO', 'permalink' => 'https://www.instagram.com/reel/DAbc123/', 'media_url' => 'https://cdn.example/v.mp4', 'caption' => 'Selam', 'timestamp' => '2026-12-20T10:00:00+0000'],
            ['id' => '2', 'media_type' => 'IMAGE', 'permalink' => 'https://www.instagram.com/p/DFoto12/'],
            ['id' => '3', 'media_type' => 'VIDEO', 'permalink' => 'https://www.instagram.com/reel/DMuzik1/'],
        ];
        Http::fake([
            'graph.facebook.com/v25.0/me/accounts*' => Http::response(['data' => [['instagram_business_account' => ['id' => '99', 'username' => 'bizim']]]]),
            'graph.facebook.com/v25.0/me/assigned_instagram_accounts*' => Http::response(['error' => ['message' => 'Tried accessing nonexisting field']], 400),
            'graph.facebook.com/v25.0/99?*' => Http::response(['business_discovery' => ['media' => ['data' => $media]]]),
        ]);
        $source = ReelSource::query()->create(['platform' => 'instagram', 'handle' => 'baskasi', 'access_token' => 'EAAgizli']);
        $this->assertSame(2, app(ReelImporter::class)->fetchSource($source));
        $this->assertSame('https://cdn.example/v.mp4', Reel::query()->where('external_id', 'DAbc123')->value('video_url'));
        $this->assertNull(Reel::query()->where('external_id', 'DMuzik1')->value('video_url'));
        Http::assertSent(fn ($request) => ! str_contains($request->url(), 'EAAgizli'));
        $this->assertStringNotContainsString('EAAgizli', (string) DB::table('reel_sources')->value('access_token'));
    }

    public function test_instagram_unified_login_token_reads_the_assigned_account(): void
    {
        Http::fake([
            'graph.facebook.com/v25.0/me/assigned_instagram_accounts*' => Http::response(['data' => [['id' => '77', 'username' => 'Ograficom']]]),
            'graph.facebook.com/v25.0/77/media*' => Http::response(['data' => [['id' => '1', 'media_type' => 'VIDEO', 'permalink' => 'https://www.instagram.com/reel/DBirlesik1/', 'media_url' => 'https://cdn.example/b.mp4', 'timestamp' => '2026-12-20T10:00:00+0000']]]),
        ]);
        $source = ReelSource::query()->create(['platform' => 'instagram', 'handle' => 'ograficom', 'access_token' => 'EAAbirlesik']);
        $this->assertSame(1, app(ReelImporter::class)->fetchSource($source));
        $this->assertSame('https://cdn.example/b.mp4', Reel::query()->where('external_id', 'DBirlesik1')->value('video_url'));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'me/accounts'));
    }

    public function test_instagram_token_of_another_account_names_the_right_one(): void
    {
        Http::fake([
            'graph.facebook.com/v25.0/me/assigned_instagram_accounts*' => Http::response(['data' => [['id' => '77', 'username' => 'ograficom']]]),
            'graph.facebook.com/v25.0/77?*' => Http::response(['error' => ['message' => '(#10) Application does not have permission for this action']], 403),
        ]);
        $source = ReelSource::query()->create(['platform' => 'instagram', 'handle' => 'ografi', 'access_token' => 'EAAbirlesik']);
        $this->expectExceptionMessage('Bu anahtar @ograficom için verilmiş, @ografi hesabını okuyamıyor.');
        app(ReelImporter::class)->fetchSource($source);
    }

    public function test_imported_reels_can_be_liked_and_commented(): void
    {
        $owner = User::factory()->create(['username' => 'ografi']);
        $reel = Reel::query()->create(['platform' => 'instagram', 'external_id' => 'DAbc123', 'url' => 'https://www.instagram.com/reel/DAbc123/', 'title' => 'Dışarıdan reels', 'published_at' => now()]);
        $this->get('/reels')->assertOk()->assertSee('data-reel-yorum="'.route('reels.comments', $reel).'"', false)->assertSee('Tepki vermek için giriş yap')->assertSee('Yorum yazmak için giriş yap')->assertSee('data-reel-duzey', false);
        $this->postJson(route('reels.like', $reel))->assertUnauthorized();
        $this->postJson(route('reels.comments.store', $reel), ['body' => 'x'])->assertUnauthorized();

        [$member, $other, $admin] = [User::factory()->create(), User::factory()->create(), User::factory()->create(['is_admin' => true])];
        $this->actingAs($member)->postJson(route('reels.like', $reel))->assertOk()->assertJson(['reaction' => 'like', 'likes' => 1]);
        $this->assertStringContainsString('aria-pressed="true"', $this->getJson('/reels')->json('html'));
        $this->postJson(route('reels.like', $reel))->assertOk()->assertJson(['reaction' => null, 'likes' => 0]);

        [$fire, $wow] = [\App\Support\CustomReactions::tokenFor('🔥'), \App\Support\CustomReactions::tokenFor('😮')];
        // Emoji tepkisi: değişir, sayılır, aynısı yeniden seçilince geri alınır.
        $this->postJson(route('reels.like', $reel), ['emoji' => '🔥'])->assertOk()->assertJson(['emoji' => $fire, 'reactions' => [['emoji' => $fire, 'count' => 1]]]);
        $this->postJson(route('reels.like', $reel), ['emoji' => '😮'])->assertOk()->assertJson(['emoji' => $wow, 'likes' => 1]);
        $this->assertStringContainsString('data-r6-benim="'.$wow.'"', $this->getJson('/reels')->json('html'));
        $this->postJson(route('reels.like', $reel), ['emoji' => 'geçersiz'])->assertForbidden();
        $this->postJson(route('reels.like', $reel), ['emoji' => '😮'])->assertOk()->assertJson(['emoji' => null, 'reactions' => []]);

        $this->postJson(route('reels.comments.store', $reel), ['body' => '  '])->assertUnprocessable();
        $this->postJson(route('reels.comments.store', $reel), ['body' => 'Harika <b>video</b>'])->assertCreated()->assertJson(['count' => 1])
            ->assertJsonPath('html', fn (string $html) => str_contains($html, 'Harika &lt;b&gt;video&lt;/b&gt;') && str_contains($html, 'data-ry-sil'));
        $comment = \App\Models\ReelComment::query()->sole();
        $this->assertSame(1, $owner->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());

        $this->actingAs($other)->getJson(route('reels.comments', $reel))->assertOk()->assertJsonPath('html', fn (string $html) => str_contains($html, 'Harika') && ! str_contains($html, 'data-ry-sil'));
        $this->deleteJson(route('reels.comments.destroy', $comment))->assertForbidden();
        $other->blockedUsers()->attach($member->id);
        $this->getJson(route('reels.comments', $reel))->assertOk()->assertJsonPath('html', fn (string $html) => ! str_contains($html, 'Harika'));
        $this->actingAs($admin)->deleteJson(route('reels.comments.destroy', $comment))->assertOk()->assertJson(['count' => 0]);

        $reel->update(['is_active' => false]);
        $this->postJson(route('reels.like', $reel))->assertNotFound();
        $this->getJson(route('reels.comments', $reel))->assertNotFound();
    }

    public function test_reel_comments_have_likes_replies_pins_and_video_replies(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        User::factory()->create(['username' => 'ografi', 'is_admin' => true]);
        $reel = Reel::query()->create(['platform' => 'instagram', 'external_id' => 'DAbc123', 'url' => 'https://www.instagram.com/reel/DAbc123/', 'title' => 'Reels', 'published_at' => now()]);
        [$first, $second] = [User::factory()->create(), User::factory()->create()];
        $store = route('reels.comments.store', $reel);
        // Tür dosyanın içeriğinden okunsun diye gerçek geçici dosya kullanılır.
        $file = function (string $name, string $content): \Illuminate\Http\UploadedFile {
            file_put_contents($path = tempnam(sys_get_temp_dir(), 'reel'), $content);

            return new \Illuminate\Http\UploadedFile($path, $name, null, null, true);
        };
        $video = fn () => $file('yanit.mp4', "\0\0\0\x18ftypmp42\0\0\0\0mp42isom".str_repeat("\0", 200));

        $top = $this->actingAs($first)->postJson($store, ['body' => 'İlk yorum'])->assertCreated()->json('id');
        $last = $this->postJson($store, ['body' => 'Son yorum'])->assertCreated()->json('id');
        $this->post($store, ['body' => 'Videolu', 'video' => $video()], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('parent_id');

        $this->actingAs($second)->postJson(route('reels.comments.like', $top))->assertOk()->assertJson(['reaction' => 'like', 'likes' => 1]);
        $fire = \App\Support\CustomReactions::tokenFor('🔥');
        $this->postJson(route('reels.comments.like', $top), ['emoji' => '🔥'])->assertOk()->assertJson(['emoji' => $fire, 'reactions' => [['emoji' => $fire, 'count' => 1]]]);
        $this->assertStringContainsString('data-r6-benim="'.$fire.'"', $this->getJson(route('reels.comments', $reel))->json('html'));
        $reply = $this->postJson($store, ['body' => 'Yanıt', 'parent_id' => $top])->assertCreated()->assertJson(['parent' => $top, 'count' => 3])->json('id');
        $this->assertSame(1, $first->notifications()->count());
        $nested = $this->actingAs($first)->post($store, ['parent_id' => $reply, 'video' => $video()], ['Accept' => 'application/json'])->assertCreated()->assertJson(['parent' => $top]);
        $path = \App\Models\ReelComment::query()->find($nested->json('id'))->video_path;
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($path);
        $this->assertStringContainsString('storage/'.$path, $nested->json('html'));
        $this->post($store, ['parent_id' => $top, 'video' => $file('kotu.mp4', '<?php echo 1;')], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('video');

        // Onay tiki ve PRO rozeti yalnız sahibinde görünür.
        $this->assertStringNotContainsString('pro-r', $this->getJson(route('reels.comments', $reel))->json('html'));
        $first->forceFill(['verification_status' => 'approved', 'pro_until' => now()->addMonth()])->save();
        $list = $this->getJson(route('reels.comments', $reel))->assertOk()->assertJson(['count' => 4, 'surum' => \App\Support\ReelFeed::version()])->json('html');
        $this->assertStringContainsString('dogru-r', $list);
        $this->assertStringContainsString('class="pro-r"', $list);
        $this->assertStringContainsString('2 yanıtı gör', $list);
        $this->assertStringNotContainsString('Sabitle', $list);
        $this->assertLessThan(strpos($list, 'İlk yorum'), strpos($list, 'Son yorum'));
        $this->assertSame(2, substr_count($this->getJson(route('reels.comments', ['reel' => $reel, 'ust' => $top]))->json('html'), 'data-ry="'));

        $this->postJson(route('reels.comments.pin', $top))->assertForbidden();
        $this->actingAs(User::query()->where('username', 'ografi')->sole())->postJson(route('reels.comments.pin', $reply))->assertUnprocessable();
        $this->postJson(route('reels.comments.pin', $last))->assertOk()->assertJson(['pinned' => true]);
        $this->postJson(route('reels.comments.pin', $top))->assertOk()->assertJson(['pinned' => true]);
        $list = $this->getJson(route('reels.comments', $reel))->json('html');
        $this->assertLessThan(strpos($list, 'Son yorum'), strpos($list, 'İlk yorum'));
        $this->assertSame(1, substr_count($list, 'Sabitlendi'));

        // Hesabını kapatan üyenin yorumu listeyi bozmaz.
        $second->delete();
        $this->getJson(route('reels.comments', ['reel' => $reel, 'ust' => $top]))->assertOk()->assertJson(['count' => 3]);

        $this->deleteJson(route('reels.comments.destroy', $top))->assertOk()->assertJson(['count' => 1]);
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($path);
    }

    public function test_facebook_page_reels_use_the_page_token(): void
    {
        Http::fake([
            'graph.facebook.com/v25.0/me/accounts*' => Http::response(['data' => [['id' => '55', 'username' => 'ografi', 'name' => 'OgraFi', 'access_token' => 'SAYFA']]]),
            'graph.facebook.com/v25.0/55/video_reels*' => Http::response(['data' => [['id' => '123456789012', 'description' => 'Sayfa reels', 'source' => 'https://video.example/a.mp4', 'created_time' => '2026-12-20T10:00:00+0000']]]),
        ]);
        $source = ReelSource::query()->create(['platform' => 'facebook', 'handle' => 'ografi', 'access_token' => 'KULLANICI']);
        $this->assertSame(1, app(ReelImporter::class)->fetchSource($source));
        Http::assertSent(fn ($request) => str_contains($request->url(), 'video_reels') && $request->hasHeader('Authorization', 'Bearer SAYFA'));
    }

    public function test_x_reads_only_new_videos_and_not_more_than_hourly(): void
    {
        Http::fake([
            'api.x.com/2/users/by/username/biri' => Http::response(['data' => ['id' => '42']]),
            'api.x.com/2/users/42/tweets*' => Http::response([
                'data' => [
                    ['id' => '1790000000000000002', 'text' => 'Video https://t.co/abc', 'created_at' => '2026-12-20T10:00:00.000Z', 'attachments' => ['media_keys' => ['7_1']]],
                    ['id' => '1790000000000000001', 'text' => 'Yalnız metin'],
                ],
                'includes' => ['media' => [['media_key' => '7_1', 'type' => 'video', 'variants' => [
                    ['content_type' => 'application/x-mpegURL', 'url' => 'https://video.twimg.com/a.m3u8'],
                    ['content_type' => 'video/mp4', 'bit_rate' => 832000, 'url' => 'https://video.twimg.com/orta.mp4'],
                    ['content_type' => 'video/mp4', 'bit_rate' => 9000000, 'url' => 'https://video.twimg.com/buyuk.mp4'],
                ]]]],
                'meta' => ['newest_id' => '1790000000000000002'],
            ]),
        ]);
        $source = ReelSource::query()->create(['platform' => 'x', 'handle' => 'biri', 'access_token' => 'T', 'is_active' => true]);
        $this->artisan('reels:fetch')->assertSuccessful();
        $reel = Reel::query()->sole();
        $this->assertSame(['Video', 'https://video.twimg.com/orta.mp4'], [$reel->title, $reel->video_url]);
        $this->assertSame('1790000000000000002', $source->fresh()->cursor);
        $this->artisan('reels:fetch')->assertSuccessful();
        Http::assertSentCount(2);
    }

    public function test_tiktok_account_is_connected_by_an_admin_and_refreshes_its_token(): void
    {
        Http::fake([
            'open.tiktokapis.com/v2/oauth/token/' => Http::response(['access_token' => 'act', 'refresh_token' => 'rft', 'expires_in' => 86400]),
            'open.tiktokapis.com/v2/video/list/*' => Http::response(['data' => ['videos' => [['id' => '7080213458555737986', 'title' => 'Tik', 'create_time' => 1766200000]]]]),
        ]);
        $source = ReelSource::query()->create(['platform' => 'tiktok', 'handle' => 'biri', 'client_key' => 'anahtar', 'client_secret' => 'sir', 'is_active' => true]);
        $this->artisan('reels:fetch')->assertSuccessful();
        Http::assertNothingSent();

        $this->actingAs(User::factory()->create())->get(route('reels.tiktok.connect', $source))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'username' => 'yonetici']));
        $location = $this->get(route('reels.tiktok.connect', $source))->assertRedirect()->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->withSession(['reels.tiktok' => ['state' => $query['state'], 'source' => $source->id]])->get('/reels/tiktok/donus?code=c&state=yanlis')->assertForbidden();
        $this->withSession(['reels.tiktok' => ['state' => $query['state'], 'source' => $source->id]])->get('/reels/tiktok/donus?code=c&state='.$query['state'])->assertRedirect(ReelManagement::getUrl(panel: 'admin'));
        $this->assertSame('Tik', Reel::query()->sole()->title);

        $source->fresh()->update(['token_expires_at' => now()->subMinute()]);
        $this->artisan('reels:fetch')->assertSuccessful();
        Http::assertSent(fn ($request) => ($request->data()['grant_type'] ?? null) === 'refresh_token');
    }

    public function test_admin_adds_a_link_and_a_channel(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get('/admin/reels')->assertForbidden();
        Http::fake([
            'www.youtube.com/oembed*' => Http::response(['title' => 'Elle eklenen', 'author_name' => 'Kanal']),
            'vm.tiktok.com/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest']),
            'www.youtube.com/feeds/videos.xml*' => Http::response($this->youtubeFeed('aaaaaaaaaaa')),
        ]);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'username' => 'yonetici']))->get('/admin/reels')->assertOk()->assertSee('Kanaldan otomatik çek');

        Livewire::test(ReelManagement::class)
            ->set('reelUrl', 'https://ornek.com/video')->call('addReel')->assertHasErrors('reelUrl')
            ->set('reelUrl', 'https://vm.tiktok.com/ZMabc/')->call('addReel')->assertHasErrors('reelUrl')
            ->set('reelUrl', 'https://www.youtube.com/shorts/abcdefghijk')->call('addReel')->assertHasNoErrors()
            ->set('platform', 'instagram')->set('channel', 'biri')->call('addSource')->assertHasErrors('accessToken')
            ->set('platform', 'youtube')->set('channel', self::CHANNEL)->call('addSource')->assertHasNoErrors()
            ->assertSee('Elle eklenen')->assertSee('Kısa & öz aaaaaaaaaaa');
        $this->assertSame(2, Reel::query()->count());
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '169.254'));
    }

    public function test_pages_survive_missing_tables_and_an_admin_can_install_them(): void
    {
        Schema::dropIfExists('reels');
        Schema::dropIfExists('reel_sources');
        DB::table('migrations')->where('migration', 'like', '2026_12_27_0%')->delete();
        SchemaFeatures::flush();

        $this->get('/reels')->assertOk();
        $this->artisan('reels:fetch')->assertSuccessful();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'username' => 'yonetici']))->get('/admin/reels')->assertOk()->assertSee('veritabanı güncellenmeli');
        Livewire::test(ReelManagement::class)->call('installTables')->assertSee('Kanaldan otomatik çek')->assertDontSee('veritabanı güncellenmeli');
        SchemaFeatures::flush();
    }

    public function test_admin_list_uses_the_panel_pagination(): void
    {
        foreach (range(1, 18) as $i) Reel::query()->create(['platform' => 'x', 'external_id' => (string) (100000 + $i), 'url' => 'https://x.com/i/status/'.(100000 + $i), 'title' => 'Kayıt '.$i.'.', 'published_at' => now()->subMinutes($i)]);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'username' => 'yonetici']));
        Livewire::test(ReelManagement::class)->assertSee('fi-pagination', false)->assertSee('Kayıt 15.')->assertDontSee('Kayıt 16.')
            ->call('gotoPage', 2)->assertSee('Kayıt 18.')->assertDontSee('Kayıt 15.');
    }

    public function test_connection_errors_never_expose_the_token(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('cURL error for https://graph.instagram.com/?access_token=IGgizli'));
        $source = ReelSource::query()->create(['platform' => 'instagram', 'handle' => 'biri', 'access_token' => 'IGgizli', 'is_active' => true]);
        $this->artisan('reels:fetch')->assertFailed();
        $this->assertStringNotContainsString('IGgizli', $source->fresh()->last_error);
    }

    public function test_member_saves_reels_to_favorites(): void
    {
        config(['redesign.enabled' => true]);
        $reel = Reel::query()->create(['platform' => 'youtube', 'external_id' => 'kaydetkayde', 'url' => 'https://www.youtube.com/shorts/kaydetkayde', 'title' => 'Kaydedilecek video', 'published_at' => now()]);
        $this->post(route('reels.save', $reel))->assertRedirect(route('login'));
        $this->get(route('reels.index'))->assertSee('Favorilere eklemek için giriş yap');

        $member = User::factory()->create();
        $this->actingAs($member)->postJson(route('reels.save', $reel))->assertOk()->assertJson(['bookmarked' => true]);
        $this->get(route('reels.index'))->assertOk()->assertSee('Favorilerden çıkar');
        $this->get(route('favorites.index'))->assertOk()->assertSee('Kaydedilen Reels')->assertSee('Kaydedilecek video')->assertDontSee('Henüz kayıtlı yazı yok');
        $this->actingAs(User::factory()->create())->get(route('favorites.index'))->assertOk()->assertDontSee('Kaydedilecek video');

        $this->actingAs($member)->postJson(route('reels.save', $reel))->assertOk()->assertJson(['bookmarked' => false]);
        $this->get(route('favorites.index'))->assertDontSee('Kaydedilen Reels');
    }
}
