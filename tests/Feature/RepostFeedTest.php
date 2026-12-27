<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteBranding;
use App\Models\Channel;
use App\Models\Advertisement;
use App\Models\Comment;
use App\Models\Post;
use App\Models\PostReaction;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\SvgSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class RepostFeedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Bu sınıf eski (Repost) tasarımı denetler; 4 Aralık 2026'dan beri varsayılan yeni tasarım (config/redesign.php).
        config(['redesign.enabled' => false]);
    }

    public function test_feed_lists_published_posts_and_searches_them(): void
    {
        $channel = Channel::create([
            'name' => 'Teknoloji',
            'slug' => 'teknoloji',
            'is_active' => true,
        ]);
        $published = $this->createPost($channel, [
            'title' => 'Aranabilir bir hikâye',
            'slug' => 'aranabilir-hikaye',
        ]);
        $this->createPost($channel, [
            'title' => 'Taslak yazı',
            'slug' => 'taslak-yazi',
            'is_published' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee($published->title)
            ->assertDontSee('Taslak yazı');

        $this->get('/?q=aranabilir')
            ->assertOk()
            ->assertSee($published->title)
            ->assertDontSee('Taslak yazı');
    }

    public function test_feed_uses_the_template_digest_show_more_and_active_filters(): void
    {
        $channel = Channel::create([
            'name' => 'Akış şablonu',
            'slug' => 'akis-sablonu',
            'is_active' => true,
        ]);

        $posts = [];
        foreach (range(1, 11) as $number) {
            $posts[] = $this->createPost($channel, [
                'title' => "Şablon yazısı {$number}",
                'slug' => "sablon-yazisi-{$number}",
            ]);
        }

        foreach (['like', 'like', 'dislike'] as $reaction) {
            PostReaction::create([
                'post_id' => $posts[0]->id,
                'user_id' => User::factory()->create()->id,
                'type' => $reaction,
            ]);
        }

        $filteredFeed = $this->get(route('posts.index', ['sort' => 'popular', 'period' => 'week']))
            ->assertOk()
            ->assertSee('<aside class="main__widgets', false)
            ->assertDontSee('<aside class="profile__aside"', false)
            ->assertSee('data-loadpost="last"', false)
            ->assertSee('data-loadpost-limit="5"', false)
            ->assertSee('data-loadpost-more="last"', false)
            ->assertSee('data-loadpost-item="last"', false)
            ->assertSee('class="post__short-title-text"', false)
            ->assertSee('class="post__footer-stats small color-gray"', false)
            ->assertSee('class="post__options card-body"', false)
            ->assertSee('<span class="post__options-count">+1</span>', false)
            ->assertSee('<nav class="navigation"', false)
            ->assertSee('Daha fazla göster')
            ->assertSee('page=2', false)
            ->assertSee('Bu hafta')
            ->assertSee('is-active', false);

        $this->assertStringContainsString(
            '<li class="dropdown-menu-item dropdown-menu-item-sm is-active"><a href="'.route('posts.index', ['period' => 'week']).'">Bu hafta</a></li>',
            $filteredFeed->getContent(),
        );

        $this->get(route('posts.index', ['sort' => 'latest', 'q' => 'Şablon yazısı 1']))
            ->assertOk()
            ->assertSee('>Tüm zamanlar</a>', false)
            ->assertDontSee('data-loadpost-more="last"', false);

        $this->get(route('posts.index', ['sort' => 'popular', 'period' => 'week', 'page' => 2]))
            ->assertOk()
            ->assertSee('Önceki')
            ->assertSee('rel="prev"', false)
            ->assertDontSee('rel="next"', false);
    }

    public function test_homepage_shows_popular_comments_and_admin_category_shortcut(): void
    {
        $channel = Channel::create([
            'name' => 'Topluluk',
            'slug' => 'topluluk',
            'is_active' => true,
        ]);
        $popularPost = $this->createPost($channel, [
            'title' => 'Çok yorum alan yazı',
            'slug' => 'cok-yorum-alan-yazi',
        ]);
        $otherPost = $this->createPost($channel, [
            'title' => 'Diğer yazı',
            'slug' => 'diger-yazi',
        ]);
        $commenter = User::factory()->create();

        $olderComment = Comment::create([
            'post_id' => $popularPost->id,
            'user_id' => $commenter->id,
            'body' => 'Popüler yazıdaki yorum.',
        ]);
        Comment::create([
            'post_id' => $popularPost->id,
            'user_id' => User::factory()->create()->id,
            'body' => 'Popüler yazıdaki ikinci yorum.',
        ]);
        Comment::create([
            'post_id' => $otherPost->id,
            'user_id' => User::factory()->create()->id,
            'body' => 'Daha az popüler yazıdaki yorum.',
        ]);
        $olderComment->forceFill(['created_at' => now()->subMinutes(2)])->save();

        $admin = User::factory()->create(['is_admin' => true]);
        $response = $this->actingAs($admin)->get('/');

        // The desktop widget is "Son yorumlar" (the mobile panel keeps "Popüler yorumlar");
        // the admin shortcut in the header menu is the admin panel.
        $response->assertOk()
            ->assertSee('Son yorumlar</h2>', false)
            ->assertSee('Popüler yorumlar')
            ->assertSee('Popüler yazıdaki yorum.')
            ->assertSee('Daha az popüler yazıdaki yorum.')
            ->assertSee('href="'.url('/admin').'"', false);

        // The widget lists the newest comments first.
        $content = $response->getContent();
        $widget = substr($content, strpos($content, 'Son yorumlar</h2>'));
        $this->assertTrue(
            strpos($widget, 'Daha az popüler yazıdaki yorum.') < strpos($widget, 'Popüler yazıdaki yorum.'),
        );

        auth()->logout();
        $this->get('/')
            ->assertOk()
            ->assertDontSee('href="'.url('/admin').'"', false);
    }

    public function test_members_page_lists_members_by_published_post_count(): void
    {
        $channel = Channel::create([
            'name' => 'Üyeler',
            'slug' => 'uyeler',
            'is_active' => true,
        ]);
        $topMember = User::factory()->create(['name' => 'Önde gelen üye']);
        $newMember = User::factory()->create(['name' => 'Yeni üye', 'username' => null]);

        $this->createPost($channel, [
            'user_id' => $topMember->id,
            'title' => 'Üyenin ilk yazısı',
            'slug' => 'uyenin-ilk-yazisi',
        ]);
        $this->createPost($channel, [
            'user_id' => $topMember->id,
            'title' => 'Üyenin ikinci yazısı',
            'slug' => 'uyenin-ikinci-yazisi',
        ]);
        $response = $this->get(route('members.index'))
            ->assertOk()
            ->assertSee('user-rating__list', false)
            ->assertSee('Yazar sıralaması')
            ->assertSee('Önde gelen üye')
            ->assertSee('Yeni üye')
            ->assertSee(route('profiles.show', $newMember), false);

        $content = $response->getContent();
        $this->assertTrue(
            strpos($content, 'Önde gelen üye') < strpos($content, 'Yeni üye'),
        );
        $response->assertSee('2 yazı')->assertDontSee('3 yazı');
    }

    public function test_statistics_page_uses_real_counts_and_original_chart_markup(): void
    {
        $channel = Channel::create([
            'name' => 'İstatistikler',
            'slug' => 'istatistikler',
            'is_active' => true,
        ]);
        $post = $this->createPost($channel, [
            'title' => 'İstatistik yazısı',
            'slug' => 'istatistik-yazisi',
        ]);
        $this->createPost($channel, [
            'title' => 'Taslak istatistik yazısı',
            'slug' => 'taslak-istatistik-yazisi',
            'is_published' => false,
        ]);
        $commenter = User::factory()->create();
        Comment::create([
            'post_id' => $post->id,
            'user_id' => $commenter->id,
            'body' => 'İstatistik yorumu',
        ]);

        $this->get(route('stats.index'))
            ->assertOk()
            ->assertSee('<article class="feed">', false)
            ->assertSee('class="main__widgets', false)
            ->assertSee('class="widget__content tagscloud"', false)
            ->assertSee('href="'.route('tags.show', ['tag' => 'örnek']).'"', false)
            ->assertSee('stats__counts', false)
            ->assertSee('statsTimelineChart', false)
            ->assertSee('statsPostsChart', false)
            ->assertSee('data-news-num="2"', false)
            ->assertSee('data-news-allow="1"', false)
            ->assertSee('stats__count-num">2</span>', false)
            ->assertSee('data-comm-num="1"', false)
            ->assertDontSee('Çevrimiçi kullanıcı ve yasaklı hesap sayıları bu projede takip edilmiyor.')
            ->assertSee(route('stats.index'), false);
    }

    public function test_empty_category_list_does_not_render_a_fake_category_card(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get('/channels')
            ->assertOk()
            ->assertSee('Henüz kanal bulunmuyor.')
            ->assertSee(route('channels.create'), false)
            ->assertDontSee('<article class="subchannel">', false);
    }

    public function test_invalid_post_cover_is_hidden_and_uploaded_cover_uses_current_site_url(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('posts/valid-cover.png', 'test image');

        $channel = Channel::create([
            'name' => 'Görseller',
            'slug' => 'gorseller',
            'is_active' => true,
        ]);
        $this->createPost($channel, [
            'title' => 'Geçersiz kapak',
            'slug' => 'gecersiz-kapak',
            'cover_image' => 'merhaba',
        ]);
        $validPost = $this->createPost($channel, [
            'title' => 'Geçerli kapak',
            'slug' => 'gecerli-kapak',
            'cover_image' => 'posts/valid-cover.png',
        ]);

        $response = $this->get('/');
        $response->assertOk()
            ->assertSee(asset('storage/posts/valid-cover.png'), false);
        $this->assertStringNotContainsString('src="'.asset('merhaba').'"', $response->getContent());
        $this->assertSame(
            asset('storage/posts/valid-cover.png'),
            $validPost->coverImageUrl(),
        );
    }

    public function test_logout_button_uses_the_original_dropdown_menu_control_styles(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('<button type="submit" form="desktopLogoutForm">', false)
            ->assertSee('<form id="desktopLogoutForm" action="'.route('logout').'" method="POST"', false)
            ->assertSee('<li class="dropdown-menu-item dropdown-menu-item-lg is-danger">', false);
    }

    public function test_post_detail_increments_views_and_does_not_expose_drafts(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('posts/detail-cover.jpg', 'cover');
        $channel = Channel::create([
            'name' => 'Yolculuk',
            'slug' => 'yolculuk',
            'is_active' => true,
        ]);
        $published = $this->createPost($channel, [
            'title' => 'Yol hikâyesi',
            'slug' => 'yol-hikayesi',
            'excerpt' => 'Kısa giriş metni.',
            'body' => "Yazının ilk paragrafı.\n\nYazının ikinci paragrafı.",
            'cover_image' => 'posts/detail-cover.jpg',
        ]);
        $draft = $this->createPost($channel, [
            'title' => 'Gizli taslak',
            'slug' => 'gizli-taslak',
            'is_published' => false,
        ]);
        Comment::create([
            'post_id' => $published->id,
            'user_id' => User::factory()->create()->id,
            'body' => "İlk yorum.\nİkinci satır.",
        ]);

        $this->get('/posts/yol-hikayesi')
            ->assertOk()
            ->assertSeeInOrder([
                'class="post__header"',
                'class="post__title-full"',
                'href="'.asset('storage/posts/detail-cover.jpg').'" data-src="'.asset('storage/posts/detail-cover.jpg').'" data-post-image-group="post-images-'.$published->id.'"',
                'class="editor',
                '<p>Yazının ilk paragrafı.</p>',
                '<p>Yazının ikinci paragrafı.</p>',
                'class="post__tags post__tags-full"',
                'class="post__footer post__footer-full"',
                '<div class="post__options',
                'aria-label="Favorilere eklemek için giriş yap"',
                'id="comments"',
            ], false)
            ->assertSee('Yorumlar (1)')
            ->assertSee('Yorum yazabilmek için giriş yapın')
            ->assertSee('Giriş yap ve yorum yaz')
            ->assertSee('İlk yorum.')
            ->assertSee('İkinci satır.')
            ->assertSee('Yorumu beğenmek için giriş yapın')
            ->assertSee('Yanıtla')
            ->assertSee('Yazı menüsünü aç')
            ->assertSee('Yorum menüsünü aç');

        $this->assertDatabaseHas('posts', ['id' => $published->id, 'views' => 1]);
        $this->get('/posts/gizli-taslak')->assertNotFound();
        $this->assertDatabaseHas('posts', ['id' => $draft->id, 'views' => 0]);
    }

    public function test_post_images_use_raw_file_links_in_both_designs(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('posts/direct-cover.jpg', 'cover');
        Storage::disk('public')->put('posts/gallery/direct-photo.png', 'photo');
        $channel = Channel::create(['name' => 'Fotoğraf', 'slug' => 'direct-photo', 'is_active' => true]);
        $post = $this->createPost($channel, [
            'cover_image' => 'posts/direct-cover.jpg',
            'media' => ['posts/gallery/direct-photo.png'],
        ]);
        $group = 'post-images-'.$post->id;
        foreach ([false, true] as $redesign) {
            config(['redesign.enabled' => $redesign]);
            foreach (['/', route('posts.show', $post)] as $page) {
                $response = $this->get($page)->assertOk()
                    ->assertDontSee('data-fancybox="'.$group.'"', false);
                $dom = new \DOMDocument();
                $this->assertTrue(@$dom->loadHTML($response->getContent()));
                $xpath = new \DOMXPath($dom);
                $this->assertGreaterThan(0, $xpath->query('//a[@href="'.asset('storage/posts/direct-cover.jpg').'" and @data-post-image-group="'.$group.'" and not(@data-fancybox)]')->length);
                $this->assertGreaterThan(0, $xpath->query('//a[@href="'.asset('storage/posts/gallery/direct-photo.png').'" and @data-post-image-group="'.$group.'" and not(@data-fancybox)]')->length);
            }
        }
    }

    public function test_post_statistics_show_actual_counts_and_are_only_on_detail(): void
    {
        $author = User::factory()->create();
        $channel = Channel::create(['name' => 'İstatistik', 'slug' => 'istatistik', 'is_active' => true]);
        $post = $this->createPost($channel, ['user_id' => $author->id, 'views' => 9]);

        foreach ([PostReaction::LIKE, PostReaction::LIKE, PostReaction::DISLIKE] as $type) {
            PostReaction::create([
                'post_id' => $post->id,
                'user_id' => User::factory()->create()->id,
                'type' => $type,
            ]);
        }
        Comment::create(['post_id' => $post->id, 'user_id' => $author->id, 'body' => 'Görünen yorum']);
        Comment::create(['post_id' => $post->id, 'user_id' => $author->id, 'body' => 'Spam yorum', 'is_spam' => true]);

        $this->get(route('posts.index'))->assertOk()->assertDontSee('data-post-statistics-open', false);

        $this->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('data-post-statistics-open', false)
            ->assertSee('id="post-statistics-dialog"', false)
            ->assertSee('data-post-stat="views">10</dd>', false)
            ->assertSee('data-post-stat="comments">1</dd>', false)
            ->assertSee('data-post-stat="ratings">3</dd>', false)
            ->assertSee('data-post-stat="likes">2</dd>', false)
            ->assertSee('data-post-stat="dislikes">1</dd>', false)
            ->assertSee('data-post-stat="score">1</dd>', false)
            ->assertSee($author->displayName())
            ->assertSee($post->published_at->copy()->locale('tr')->translatedFormat('j F Y'));
    }

    public function test_members_can_react_and_comment_on_a_published_post(): void
    {
        $user = User::factory()->create();
        $channel = Channel::create([
            'name' => 'Topluluk',
            'slug' => 'topluluk',
            'is_active' => true,
        ]);
        $post = $this->createPost($channel, [
            'title' => 'Etkileşim testi',
            'slug' => 'etkilesim-testi',
        ]);

        $this->actingAs($user)
            ->post('/posts/'.$post->slug.'/reactions/like')
            ->assertRedirect();
        $this->assertDatabaseHas('post_reactions', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'type' => 'like',
        ]);

        $this->post('/posts/'.$post->slug.'/reactions/dislike')
            ->assertRedirect();
        $this->assertDatabaseHas('post_reactions', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'type' => 'dislike',
        ]);
        $this->assertDatabaseCount('post_reactions', 1);

        $response = $this->post('/posts/'.$post->slug.'/comments', ['body' => 'Güzel paylaşım.']);
        $comment = Comment::query()->where('body', 'Güzel paylaşım.')->firstOrFail();
        $response->assertRedirect(route('posts.show', $post).'#comment-'.$comment->id);

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'body' => 'Güzel paylaşım.',
        ]);

        $this->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Güzel paylaşım.')
            ->assertSee('name="body"', false)
            ->assertSee('aria-label="Beğenme" aria-pressed="true"', false);

        $this->get(route('profiles.show', $user->username))
            ->assertOk()
            ->assertSee('data-tab-panel="comments"', false)
            ->assertSee('Güzel paylaşım.')
            ->assertSee($post->title);
    }

    public function test_members_can_like_comments_and_reply_to_them(): void
    {
        $author = User::factory()->create();
        $member = User::factory()->create();
        $channel = Channel::create([
            'name' => 'Yorumlar',
            'slug' => 'yorumlar',
            'is_active' => true,
        ]);
        $post = $this->createPost($channel, [
            'user_id' => $author->id,
            'slug' => 'yorum-etkilesimi',
        ]);
        $comment = Comment::create([
            'post_id' => $post->id,
            'user_id' => $author->id,
            'body' => 'Ana yorum',
        ]);

        $this->actingAs($member)
            ->post(route('posts.comments.reactions.like', ['post' => $post, 'comment' => $comment]))
            ->assertRedirect();
        $this->assertDatabaseHas('comment_reactions', [
            'comment_id' => $comment->id,
            'user_id' => $member->id,
        ]);

        $this->post(route('posts.comments.store', $post), [
            'body' => 'Yoruma yanıt',
            'parent_id' => $comment->id,
        ])->assertRedirect(route('posts.show', $post).'#comment-'.Comment::query()->where('body', 'Yoruma yanıt')->value('id'));

        $reply = Comment::query()->where('body', 'Yoruma yanıt')->firstOrFail();
        $this->assertSame($comment->id, $reply->parent_id);

        $this->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Ana yorum')
            ->assertSee('Yoruma yanıt')
            ->assertSee('1 yanıt')
            ->assertSee('aria-pressed="true"', false);

        $this->post(route('posts.comments.reactions.like', ['post' => $post, 'comment' => $comment]))
            ->assertRedirect();
        $this->assertDatabaseMissing('comment_reactions', [
            'comment_id' => $comment->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_post_comments_use_a_safe_public_name_and_reference_button_style(): void
    {
        $author = User::factory()->create([
            'name' => 'enesbodur@ografi.com',
            'username' => 'enesbodur@ografi.com',
            'full_name' => null,
        ]);
        $member = User::factory()->create();
        $channel = Channel::create([
            'name' => 'Yorum görünümü',
            'slug' => 'yorum-gorunumu',
            'is_active' => true,
        ]);
        $post = $this->createPost($channel, [
            'user_id' => $author->id,
            'slug' => 'yorum-gorunumu',
        ]);
        $comment = Comment::create([
            'post_id' => $post->id,
            'user_id' => $author->id,
            'body' => 'Örnek yorum.',
        ]);

        $this->actingAs($member)
            ->get(route('posts.show', ['post' => $post, 'reply_to' => $comment->id]))
            ->assertOk()
            ->assertSee('enesbodur kullanıcısına yanıt yazıyorsunuz.')
            ->assertSee('>enesbodur</a>', false)
            ->assertDontSee('>enesbodur@ografi.com</a>', false)
            ->assertSee('aria-label="enesbodur"', false)
            ->assertDontSee('aria-label="enesbodur@ografi.com"', false)
            ->assertSee('btn-link comment__rating', false);

        $this->get(route('profiles.show', $author))
            ->assertOk()
            ->assertSee('@enesbodur')
            ->assertDontSee('@enesbodur@ografi.com');
    }

    public function test_members_can_upload_and_view_comment_images(): void
    {
        Storage::fake('public');
        $member = User::factory()->create();
        $channel = Channel::create([
            'name' => 'Fotoğraflar',
            'slug' => 'fotograflar',
            'is_active' => true,
        ]);
        $post = $this->createPost($channel, ['slug' => 'yorum-fotograflari']);

        $this->actingAs($member)
            ->post(route('posts.comments.store', $post), [
                'body' => 'Yol fotoğrafı',
                'images' => [UploadedFile::fake()->image('road-trip.png')],
            ])
            ->assertRedirect();

        $comment = Comment::query()->where('body', 'Yol fotoğrafı')->firstOrFail();
        $imagePath = $comment->images[0];
        Storage::disk('public')->assertExists($imagePath);

        $this->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('comments-image-gallery', false)
            ->assertSee(asset('storage/'.$imagePath), false)
            ->assertSee('type="file" name="images[]"', false);
    }

    public function test_admins_can_delete_selected_comments_and_their_images(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('comments/selected.png', 'image');
        $admin = User::factory()->create(['is_admin' => true]);
        $channel = Channel::create([
            'name' => 'Moderasyon',
            'slug' => 'moderasyon',
            'is_active' => true,
        ]);
        $post = $this->createPost($channel, ['slug' => 'yorum-moderasyonu']);
        $comment = Comment::create([
            'post_id' => $post->id,
            'user_id' => User::factory()->create()->id,
            'body' => 'Silinecek yorum',
            'images' => ['comments/selected.png'],
        ]);
        $reply = Comment::create([
            'post_id' => $post->id,
            'user_id' => User::factory()->create()->id,
            'parent_id' => $comment->id,
            'body' => 'Silinecek yanıt',
        ]);

        $this->actingAs($admin)
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('comment-moderation-form', false)
            ->assertSee('name="selected_comments[]"', false);

        $this->post(route('posts.comments.moderate', $post), [
            'action' => 'delete',
            'selected_comments' => [$comment->id],
        ])
            ->assertRedirect(route('posts.show', $post).'#comments')
            ->assertSessionHas('status', 'Seçilen yorumlar silindi.');

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
        $this->assertDatabaseMissing('comments', ['id' => $reply->id]);
        Storage::disk('public')->assertMissing('comments/selected.png');
    }

    public function test_profile_uses_the_original_layout_and_supports_users_without_usernames(): void
    {
        $user = User::factory()->create([
            'username' => null,
            'bio' => 'Profil açıklama metni.',
        ]);
        $channel = Channel::create([
            'name' => 'Profil kanalı',
            'slug' => 'profil-kanali',
            'is_active' => true,
        ]);
        $post = $this->createPost($channel, [
            'user_id' => $user->id,
            'title' => 'Profil yazısı',
            'slug' => 'profil-yazisi',
        ]);

        $this->actingAs($user)
            ->get(route('profiles.show', $user))
            ->assertOk()
            ->assertSee('profile__aside', false)
            ->assertSee('profile-panel-posts', false)
            ->assertSee('<article class="card post">', false)
            ->assertSee('class="post__short-title-text"', false)
            ->assertSee('class="post__footer card-body"', false)
            ->assertSee('class="post__options card-body"', false)
            ->assertSee('class="post-publication-meta"', false)
            ->assertSee('Profil açıklama metni.')
            ->assertSee('Profil yazısı')
            ->assertSee(route('profiles.show', $user), false);

        $this->get('/users/'.$user->id)
            ->assertOk()
            ->assertSee('Profil yazısı');
    }

    public function test_members_can_create_posts_from_the_original_style_form(): void
    {
        $author = User::factory()->create();
        $channel = Channel::create([
            'name' => 'Teknoloji',
            'slug' => 'teknoloji',
            'is_active' => true,
        ]);

        $this->actingAs($author)
            ->get('/posts/create')
            ->assertOk()
            ->assertSee('action="'.route('posts.store').'"', false)
            ->assertSee('class="repost-modal-backdrop addpost post-create-simple post-create-modal-page" id="createPostModal"', false)
            ->assertDontSee('<aside class="main__widgets', false)
            ->assertSee('name="title"', false)
            ->assertSee('name="body"', false);

        $this->post('/posts', [
            'title' => 'Yeni bir paylaşım',
            'channel_id' => $channel->id,
            'excerpt' => 'Yazının kısa açıklaması.',
            'body' => 'Yayınlanan yazının içeriği.',
            'tags' => 'laravel, php, laravel',
            'is_adult' => '1',
        ])->assertRedirect('/posts/yeni-bir-paylasim');

        $this->assertDatabaseHas('posts', [
            'user_id' => $author->id,
            'channel_id' => $channel->id,
            'slug' => 'yeni-bir-paylasim',
            'is_published' => true,
            'is_adult' => true,
            'tags' => json_encode(['laravel', 'php']),
        ]);
    }

    public function test_composer_suggests_existing_tags_by_turkish_prefix(): void
    {
        \App\Models\Tag::create(['name' => 'Atatürk', 'slug' => 'ataturk']);
        \App\Models\Tag::create(['name' => 'Atatürkçülük', 'slug' => 'ataturkculuk']);
        \App\Models\Tag::create(['name' => 'Teknoloji', 'slug' => 'teknoloji']);
        $this->getJson(route('posts.tag-suggestions', ['q' => 'Ata']))->assertUnauthorized();
        $this->actingAs(User::factory()->create())
            ->getJson(route('posts.tag-suggestions', ['q' => '#Atatür']))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['name' => 'Atatürk', 'slug' => 'ataturk'])
            ->assertJsonMissing(['name' => 'Teknoloji']);
        $this->getJson(route('posts.tag-suggestions', ['q' => '']))->assertOk()->assertExactJson([]);
    }

    public function test_post_edit_history_records_actual_editors_and_ignores_views(): void
    {
        $author = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $channel = Channel::create(['name' => 'Geçmiş', 'slug' => 'gecmis', 'is_active' => true]);
        $post = $this->createPost($channel, ['user_id' => $author->id]);

        $this->getJson(route('posts.edit-history', $post))->assertOk()->assertJsonPath('count', 0);
        $historyAttribute = 'data-edit-history-url="'.route('posts.edit-history', $post).'"';
        $this->actingAs($author)->get(route('posts.show', $post))->assertOk()
            ->assertDontSee($historyAttribute, false);
        $this->getJson(route('posts.edit-history', $post))->assertJsonPath('count', 0);

        $post->refresh()->update(['body' => 'Yazarın düzenlemesi.']);
        $post->save();
        $this->get(route('posts.show', $post))->assertOk()->assertSee($historyAttribute, false);
        $this->actingAs($admin);
        $post->refresh()->update(['body' => 'Yöneticinin düzenlemesi.']);

        $this->getJson(route('posts.edit-history', $post))->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonPath('entries.0.editor', $admin->displayName())
            ->assertJsonPath('entries.1.editor', $author->displayName());
        $post->update(['is_published' => false]);
        $this->getJson(route('posts.edit-history', $post))->assertNotFound();
    }

    public function test_manual_post_source_is_saved_rendered_updated_and_removed(): void
    {
        $author = User::factory()->create();
        $channel = Channel::create(['name' => 'Kaynak', 'slug' => 'kaynak', 'is_active' => true]);
        $source = 'https://www.facebook.com/share/p/123456/';
        $fields = ['title' => 'Kaynaklı yazı', 'excerpt' => 'Yazı özeti.', 'body' => 'Yazı içeriği.', 'channel_id' => $channel->id];
        $this->actingAs($author)->post(route('posts.store'), $fields + ['content_source' => $source])->assertRedirect();
        $post = Post::query()->where('title', $fields['title'])->firstOrFail();
        $this->assertSame($source, $post->content_source);
        $this->get(route('posts.show', $post))->assertOk()
            ->assertSee('class="post-source-card"', false)
            ->assertSee('href="'.$source.'"', false)
            ->assertSee('<strong>facebook.com</strong>', false);
        // Kaynak alanı çok satırlı ("Kaynak adı | https://..."), değer textarea'nın içinde.
        $this->get(route('posts.edit', $post))->assertOk()->assertSee('name="content_source"', false)->assertSee('>'.$source.'</textarea>', false);

        $this->patch(route('posts.update', $post), $fields + ['content_source' => 'https://www.aa.com.tr/'])->assertRedirect();
        $this->assertSame('https://www.aa.com.tr/', $post->refresh()->content_source);
        $this->get(route('posts.show', $post))->assertOk()->assertSee('<strong>aa.com.tr</strong>', false);

        $this->patch(route('posts.update', $post), $fields + ['content_source' => 'javascript:alert(1)'])->assertRedirect();
        $this->get(route('posts.show', $post))->assertOk()->assertDontSee('href="javascript:alert(1)"', false);

        $this->patch(route('posts.update', $post), $fields + ['content_source' => ''])->assertRedirect();
        $this->assertNull($post->refresh()->content_source);
        $this->get(route('posts.show', $post))->assertOk()->assertDontSee('class="post-source-card"', false);
    }

    public function test_article_contents_lists_actual_headings_with_unique_safe_anchors(): void
    {
        $channel = Channel::create(['name' => 'İçindekiler', 'slug' => 'icindekiler', 'is_active' => true]);
        $post = $this->createPost($channel, ['body' => json_encode(['blocks' => [
            ['type' => 'paragraph', 'data' => ['text' => 'Giriş paragrafı']],
            ['type' => 'header', 'data' => ['level' => 2, 'text' => '<b>Türk tarihi</b>']],
            ['type' => 'header', 'data' => ['level' => 3, 'text' => 'Türk tarihi']],
            ['type' => 'header', 'data' => ['level' => 4, 'text' => '&lt;örnek&gt;']],
            ['type' => 'header', 'data' => ['level' => 2, 'text' => ' ']],
        ]])]);
        $prefix = 'post-'.$post->id.'-heading-';
        $this->get(route('posts.show', $post))->assertOk()->assertDontSee('data-post-toc', false);
        $post->update(['show_toc' => true]);
        $this->get(route('posts.show', $post))->assertOk()
            ->assertSee('data-post-toc', false)
            ->assertSee('(3 başlık)')
            ->assertSeeInOrder(['href="#'.$prefix.'2"', 'href="#'.$prefix.'3"', 'href="#'.$prefix.'4"'], false)
            ->assertSee('id="'.$prefix.'2"', false)
            ->assertSee('id="'.$prefix.'3"', false)
            ->assertSee('id="'.$prefix.'4"', false)
            ->assertDontSee('href="#'.$prefix.'5"', false)
            ->assertSee('&lt;örnek&gt;', false);
        $post->update(['body' => json_encode(['blocks' => [
            ['type' => 'paragraph', 'data' => ['text' => '<strong>Eski ara başlık</strong>']],
            ['type' => 'paragraph', 'data' => ['text' => '<b>Bu bir açıklama cümlesidir.</b>']],
            ['type' => 'paragraph', 'data' => ['text' => 'Normal paragraf']],
        ]])]);
        $this->get(route('posts.show', $post))->assertOk()
            ->assertSee('(1 başlık)')
            ->assertSee('href="#'.$prefix.'1"', false)
            ->assertDontSee('href="#'.$prefix.'2"', false)
            ->assertDontSee('href="#'.$prefix.'3"', false);
        $post->update(['body' => 'Başlıksız düz yazı']);
        $this->get(route('posts.show', $post))->assertOk()
            ->assertDontSee('data-post-toc', false);
    }

    public function test_author_can_opt_in_and_out_of_article_contents_per_post(): void
    {
        $author = User::factory()->create();
        $channel = Channel::create(['name' => 'Uzun yazı', 'slug' => 'uzun-yazi', 'is_active' => true]);
        $fields = ['title' => 'İsteğe bağlı içindekiler', 'excerpt' => 'Özet', 'channel_id' => $channel->id,
            'body' => json_encode(['blocks' => [['type' => 'header', 'data' => ['level' => 2, 'text' => 'Bir bölüm']]]])];
        $this->actingAs($author)->post(route('posts.store'), $fields + ['show_toc' => '1'])->assertRedirect();
        $post = Post::query()->where('title', $fields['title'])->firstOrFail();
        $this->assertTrue($post->show_toc);
        $this->get(route('posts.show', $post))->assertOk()->assertSee('data-post-toc', false);
        $this->get(route('posts.edit', $post))->assertOk()->assertSee('id="post-show-toc" name="show_toc" value="1" checked', false);
        $this->patch(route('posts.update', $post), $fields)->assertRedirect();
        $this->assertTrue($post->refresh()->show_toc);
        $this->patch(route('posts.update', $post), $fields + ['show_toc' => '0'])->assertRedirect();
        $this->assertFalse($post->refresh()->show_toc);
        $this->get(route('posts.show', $post))->assertOk()->assertDontSee('data-post-toc', false);
    }

    public function test_repost_publishes_comment_as_a_new_post_with_original_reference(): void
    {
        $author = User::factory()->create();
        $viewer = User::factory()->create();
        $channel = Channel::create(['name' => 'Alıntı', 'slug' => 'alinti', 'is_active' => true]);
        $original = $this->createPost($channel, ['user_id' => $author->id, 'title' => 'Orijinal yazı']);
        $this->actingAs($viewer)->get(route('posts.reposts.create', $original))->assertOk()
            ->assertSee('Orijinal yazı')
            ->assertSee('id="createPostModal"', false)
            ->assertSee('data-quote-composer', false)
            ->assertSee('id="post-title"', false)
            ->assertSee('id="post-channel"', false)
            ->assertSee('id="post-editorjs"', false)
            ->assertSee('data-gallery-open', false)
            ->assertSee('data-composer-tags-toggle', false)
            ->assertSee('id="postSettingsBtn"', false);
        $this->post(route('posts.reposts.toggle', $original), [])->assertSessionHasErrors('body');
        $this->post(route('posts.reposts.toggle', $original), [
            'title' => 'Alıntı üzerine düşünceler',
            'body' => 'Benim değerlendirmem.',
            'excerpt' => 'Benim değerlendirmem.',
            'channel_id' => $channel->id,
            'tags' => 'tarih',
            'content_source' => 'https://example.com/',
            'show_toc' => '1',
            'video_url' => 'https://www.youtube.com/watch?v=example',
        ])->assertRedirect();
        $quote = Post::query()->where('quoted_post_id', $original->id)->firstOrFail();
        $this->assertSame($viewer->id, $quote->user_id);
        $this->assertTrue($quote->is_published);
        $this->assertSame('Benim değerlendirmem.', $quote->excerpt);
        $this->assertSame('Alıntı üzerine düşünceler', $quote->title);
        $this->assertSame($channel->id, $quote->channel_id);
        $this->assertSame('https://example.com/', $quote->content_source);
        $this->assertTrue($quote->show_toc);
        $this->assertSame('https://www.youtube.com/watch?v=example', $quote->video_url);
        $this->get(route('posts.show', $quote))->assertOk()->assertSee('Benim değerlendirmem.')->assertSee('Orijinal yazı');
        $this->get(route('posts.index'))->assertOk()->assertSee('Benim değerlendirmem.');
        $this->get(route('profiles.show', $viewer))->assertOk()->assertSee('Benim değerlendirmem.');
        $this->post(route('posts.reposts.toggle', $original), [
            'body' => json_encode(['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Başlıksız yorum']]]]),
        ])->assertRedirect();
        $this->assertDatabaseHas('posts', [
            'quoted_post_id' => $original->id,
            'user_id' => $viewer->id,
            'title' => 'Yeniden paylaşım: '.$original->title,
            'excerpt' => 'Başlıksız yorum',
            'is_published' => true,
        ]);
        $original->update(['is_published' => false]);
        $this->get(route('posts.show', $quote))->assertOk()->assertSee('Orijinal gönderi artık görüntülenemiyor.');
        $this->get(route('posts.reposts.create', $original))->assertNotFound();
    }

    public function test_author_can_edit_post_with_existing_tags(): void
    {
        $author = User::factory()->create();
        $channel = Channel::create([
            'name' => 'Teknoloji',
            'slug' => 'teknoloji',
            'is_active' => true,
        ]);
        $post = $this->createPost($channel, [
            'user_id' => $author->id,
            'tags' => ['laravel', 'php'],
        ]);

        $this->actingAs($author)
            ->get(route('posts.edit', $post))
            ->assertOk()
            ->assertSee('value="laravel, php"', false)
            ->assertSee('action="'.route('posts.update', $post).'"', false)
            ->assertSee('name="_method" value="PATCH"', false);

        $this->patch(route('posts.update', $post), [
            'title' => 'Güncellenen yazı',
            'channel_id' => $channel->id,
            'excerpt' => 'Güncellenen açıklama.',
            'body' => 'Güncellenen yazı içeriği.',
            'tags' => 'laravel, php',
        ])->assertRedirect(route('posts.show', $post));

        $post->refresh();
        $this->assertSame('Güncellenen yazı içeriği.', $post->body);
        $this->assertSame(['laravel', 'php'], $post->tags);

        $this->actingAs(User::factory()->create())
            ->get(route('posts.edit', $post))
            ->assertForbidden();
        $this->patch(route('posts.update', $post), [
            'title' => 'Yetkisiz değişiklik',
        ])->assertForbidden();
    }

    public function test_editor_inline_formatting_renders_safely_in_post_detail(): void
    {
        $channel = Channel::create(['name' => 'Yazılar', 'slug' => 'yazilar', 'is_active' => true]);
        $post = $this->createPost($channel, [
            'body' => json_encode(['blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => '<b>Eski Türkler</b><br><i>İtalik</i><img src=x onerror=editorXss()>']],
                ['type' => 'code', 'data' => ['code' => '<b>Örnek</b>']],
            ]]),
        ]);

        $this->get(route('posts.show', $post))->assertOk()
            ->assertSee('<p><b>Eski Türkler</b><br><i>İtalik</i></p>', false)
            ->assertSee('&lt;b&gt;Örnek&lt;/b&gt;', false)
            ->assertDontSee('&lt;b&gt;Eski Türkler&lt;/b&gt;', false)
            ->assertDontSee('editorXss()', false);
    }

    public function test_public_post_open_graph_contains_real_cover_dimensions_in_both_layouts(): void
    {
        Storage::fake('public');
        $channel = Channel::create(['name' => 'Paylaşım', 'slug' => 'paylasim', 'is_active' => true]);
        $cover = 'posts/share-cover.png';
        $uploadedCover = UploadedFile::fake()->image('cover.png', 1200, 630);
        Storage::disk('public')->put($cover, file_get_contents($uploadedCover->getPathname()));
        $post = $this->createPost($channel, ['cover_image' => $cover, 'audience' => 'public']);

        foreach ([false, true] as $redesign) {
            config(['redesign.enabled' => $redesign]);
            $response = $this->withHeaders(['User-Agent' => 'facebookexternalhit/1.1'])
                ->get(route('posts.show', $post))->assertOk()
                ->assertSee('<meta property="og:image" content="'.asset('storage/'.$cover).'">', false)
                ->assertSee('<meta property="og:image:width" content="1200">', false)
                ->assertSee('<meta property="og:image:height" content="630">', false)
                ->assertSee('<meta property="og:image:type" content="image/png">', false);
            $this->assertSame(1, substr_count($response->getContent(), '<meta property="og:image"'));
            $this->assertLessThan(strpos($response->getContent(), '</head>'), strpos($response->getContent(), '<meta property="og:image"'));
        }
    }

    public function test_post_social_preview_prefers_cover_then_first_article_image(): void
    {
        Storage::fake('public');
        $channel = Channel::create(['name' => 'SEO', 'slug' => 'seo', 'is_active' => true]);
        $first = 'posts/gallery/first.png';
        $second = 'posts/gallery/second.png';
        $cover = 'posts/cover.png';
        foreach ([$first, $second, $cover] as $path) {
            Storage::disk('public')->put($path, 'image');
        }

        $post = $this->createPost($channel, [
            'media' => [$first, $second],
            'body' => json_encode(['blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'İlk paragraf']],
                ['type' => 'postImage', 'data' => ['path' => $second, 'alt' => 'Tarihi ahşap yapı']],
                ['type' => 'postImage', 'data' => ['path' => $first]],
            ]]),
        ]);
        $this->assertSame(asset('storage/'.$second), $post->socialPreviewImageUrl());
        $this->get(route('posts.show', $post))->assertOk()
            ->assertSee('<meta property="og:image" content="'.asset('storage/'.$second).'">', false)
            ->assertSee('<meta name="twitter:image" content="'.asset('storage/'.$second).'">', false)
            ->assertSee('<meta property="og:image:alt" content="Tarihi ahşap yapı">', false)
            ->assertSee('<meta name="twitter:image:alt" content="Tarihi ahşap yapı">', false)
            ->assertSee('"image":[{"@type":"ImageObject","contentUrl":"'.asset('storage/'.$second).'","caption":"Tarihi ahşap yapı"}', false)
            ->assertSee('alt="Tarihi ahşap yapı"', false);

        $post->update(['cover_image' => $cover]);
        $this->get(route('posts.show', $post))->assertOk()
            ->assertSee('<meta property="og:image" content="'.asset('storage/'.$cover).'">', false);

        $post->update(['cover_image' => null, 'body' => 'Eski yazı']);
        $this->assertSame(asset('storage/'.$first), $post->socialPreviewImageUrl());
        $post->update(['media' => []]);
        $this->assertNull($post->socialPreviewImageUrl());
    }

    public function test_independent_image_blocks_preserve_text_and_image_order_when_created_and_edited(): void
    {
        Storage::fake('public');
        $author = User::factory()->create();
        $channel = Channel::create(['name' => 'Galeri', 'slug' => 'galeri', 'is_active' => true]);
        $this->actingAs($author)->post(route('posts.store'), [
            'title' => 'Sıralı görseller', 'excerpt' => 'Yazı özeti.', 'channel_id' => $channel->id,
            'body' => json_encode(['blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Birinci paragraf']],
                ['type' => 'postImage', 'data' => ['uploadIndex' => 0, 'alt' => '  <b>İlk fotoğraf</b>  ']],
                ['type' => 'paragraph', 'data' => ['text' => 'İkinci paragraf']],
                ['type' => 'postImage', 'data' => ['uploadIndex' => 1]],
                ['type' => 'paragraph', 'data' => ['text' => 'Üçüncü paragraf']],
                ['type' => 'postImage', 'data' => ['path' => 'posts/gallery/foreign.png']],
            ]]),
            'media' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')],
        ])->assertRedirect();
        $post = Post::query()->where('title', 'Sıralı görseller')->firstOrFail();
        [$first, $second] = $post->media;
        $blocks = json_decode($post->body, true)['blocks'];
        $this->assertCount(5, $blocks);
        $this->assertSame(['path' => $first, 'isAdult' => false, 'alt' => 'İlk fotoğraf'], $blocks[1]['data']);
        $this->assertSame(['path' => $second, 'isAdult' => false], $blocks[3]['data']);
        $this->get(route('posts.show', $post))->assertOk()->assertSeeInOrder([
            '<p>Birinci paragraf</p>', 'src="'.asset('storage/'.$first).'"',
            '<p>İkinci paragraf</p>', 'src="'.asset('storage/'.$second).'"', '<p>Üçüncü paragraf</p>',
        ], false);

        $this->patch(route('posts.update', $post), [
            'title' => $post->title, 'excerpt' => $post->excerpt, 'channel_id' => $channel->id,
            'body' => json_encode(['blocks' => [$blocks[0], $blocks[3], $blocks[2], $blocks[1], $blocks[4]]]),
        ])->assertRedirect();
        $this->get(route('posts.show', $post))->assertOk()->assertSeeInOrder([
            '<p>Birinci paragraf</p>', 'src="'.asset('storage/'.$second).'"',
            '<p>İkinci paragraf</p>', 'src="'.asset('storage/'.$first).'"',
        ], false);
    }

    public function test_image_seo_fields_are_saved_and_rendered_for_new_and_edited_posts(): void
    {
        Storage::fake('public');
        $author = User::factory()->create();
        $channel = Channel::create(['name' => 'Görsel SEO', 'slug' => 'gorsel-seo', 'is_active' => true]);
        $this->actingAs($author)->get(route('posts.create'))->assertOk()
            ->assertSee('data-image-seo-dialog', false)->assertSee('Alternatif metin (ALT)');
        $this->post(route('posts.store'), [
            'title' => 'Görsel SEO testi', 'excerpt' => 'Fotoğraf açıklaması.', 'channel_id' => $channel->id,
            'body' => json_encode(['blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Bir fotoğraf']],
                ['type' => 'postImage', 'data' => ['uploadIndex' => 0, 'alt' => '  <b>Ahşap ev</b>  ', 'caption' => ' <i>Tarihi yapı</i> ']],
            ]]),
            'cover_image' => UploadedFile::fake()->image('cover.png'),
            'cover_alt' => 'Kapak açıklaması',
            'cover_caption' => 'Kapak bilgisi',
            'media' => [UploadedFile::fake()->image('gallery.png')],
        ])->assertRedirect();
        $post = Post::query()->where('title', 'Görsel SEO testi')->firstOrFail();
        $data = json_decode($post->body, true);
        $this->assertSame('Ahşap ev', $data['blocks'][1]['data']['alt']);
        $this->assertSame('Tarihi yapı', $data['blocks'][1]['data']['caption']);
        $this->assertSame($post->cover_image, $data['coverSeo']['path']);
        $this->assertSame('Kapak açıklaması', $post->coverSeoValue('alt'));
        $this->get(route('posts.show', $post))->assertOk()
            ->assertSee('alt="Ahşap ev"', false)
            ->assertSee('class="post-image-caption"', false)
            ->assertSee('Tarihi yapı')
            ->assertSee('<meta property="og:image:alt" content="Kapak açıklaması">', false)
            ->assertSee('"caption":"Kapak bilgisi"', false);
        $this->get(route('posts.edit', $post))->assertOk()
            ->assertSee('data-image-seo-dialog', false)
            ->assertSee('Kapak açıklaması');
        $data['blocks'][1]['data']['alt'] = 'Düzenlenen fotoğraf';
        $data['blocks'][1]['data']['caption'] = '';
        $this->patch(route('posts.update', $post), [
            'title' => $post->title, 'excerpt' => $post->excerpt, 'channel_id' => $channel->id,
            'body' => json_encode($data),
            'cover_alt' => 'Yeni kapak metni', 'cover_caption' => '',
        ])->assertRedirect();
        $post->refresh();
        $this->assertSame('Yeni kapak metni', $post->coverSeoValue('alt'));
        $this->assertSame('', $post->coverSeoValue('caption'));
        $this->get(route('posts.show', $post))->assertOk()
            ->assertSee('alt="Düzenlenen fotoğraf"', false)
            ->assertDontSee('class="post-image-caption"', false);
        $this->patch(route('posts.update', $post), [
            'title' => $post->title, 'excerpt' => $post->excerpt, 'channel_id' => $channel->id,
            'body' => $post->body, 'remove_cover' => true,
        ])->assertRedirect();
        $this->assertArrayNotHasKey('coverSeo', json_decode($post->fresh()->body, true));
    }

    public function test_seo_filenames_work_for_uploads_and_remove_unreferenced_originals(): void
    {
        Storage::fake('public');
        $author = User::factory()->create();
        $channel = Channel::create(['name' => 'Dosya SEO', 'slug' => 'dosya-seo', 'is_active' => true]);
        $this->actingAs($author)->get(route('posts.create'))->assertOk()
            ->assertSee('SEO uyumlu dosya adı')
            ->assertSee('data-image-seo-filename', false);

        $this->post(route('posts.store'), [
            'title' => 'Dosya SEO testi', 'excerpt' => 'Görsel dosyaları.', 'channel_id' => $channel->id,
            'body' => json_encode(['blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Fotoğraf']],
                ['type' => 'postImage', 'data' => ['uploadIndex' => 0, 'filename' => 'Türk Tarihi.png', 'alt' => 'Tarihi yapı']],
                ['type' => 'postImage', 'data' => ['uploadIndex' => 1, 'filename' => 'Türk Tarihi']],
            ]]),
            'cover_image' => UploadedFile::fake()->image('cover.png'),
            'cover_filename' => 'OgraFi Bilgi ve Keşif.jpg',
            'cover_alt' => 'Kapak metni',
            'media' => [UploadedFile::fake()->image('one.png'), UploadedFile::fake()->image('two.png')],
        ])->assertRedirect();
        $post = Post::query()->where('title', 'Dosya SEO testi')->firstOrFail();
        $oldCover = $post->cover_image;
        [$oldFirst, $second] = $post->media;
        $this->assertMatchesRegularExpression('~^posts/ografi-bilgi-ve-kesif-[a-f0-9]{12}\.png$~', $oldCover);
        $this->assertMatchesRegularExpression('~^posts/gallery/turk-tarihi-[a-f0-9]{12}\.png$~', $oldFirst);
        $this->assertMatchesRegularExpression('~^posts/gallery/turk-tarihi-[a-f0-9]{12}\.png$~', $second);
        $this->assertNotSame($oldFirst, $second);
        Storage::disk('public')->assertExists([$oldCover, $oldFirst, $second]);
        $coverBytes = Storage::disk('public')->get($oldCover);
        $firstBytes = Storage::disk('public')->get($oldFirst);

        $data = json_decode($post->body, true);
        $data['blocks'][1]['data']['filename'] = 'Ahşap Mezar';
        $this->patch(route('posts.update', $post), [
            'title' => $post->title, 'excerpt' => $post->excerpt, 'channel_id' => $channel->id,
            'body' => json_encode($data), 'cover_filename' => 'Yeni Kapak',
        ])->assertRedirect();
        $post->refresh();
        $newCover = $post->cover_image;
        $newFirst = $post->media[0];
        $this->assertMatchesRegularExpression('~^posts/yeni-kapak-[a-f0-9]{12}\.png$~', $newCover);
        $this->assertMatchesRegularExpression('~^posts/gallery/ahsap-mezar-[a-f0-9]{12}\.png$~', $newFirst);
        $this->assertSame($second, $post->media[1]);
        Storage::disk('public')->assertExists([$newCover, $newFirst, $second]);
        Storage::disk('public')->assertMissing([$oldCover, $oldFirst]);
        $this->assertSame($firstBytes, Storage::disk('public')->get($newFirst));
        $this->assertSame($coverBytes, Storage::disk('public')->get($newCover));
        $data = json_decode($post->body, true);
        $this->assertSame($newFirst, $data['blocks'][1]['data']['path']);
        $this->assertSame('Kapak metni', $post->coverSeoValue('alt'));
        $this->assertArrayNotHasKey('filename', $data['blocks'][1]['data']);
        $this->get(route('posts.show', $post))->assertOk()
            ->assertSee(asset('storage/'.$newFirst), false)
            ->assertSee(asset('storage/'.$newCover), false)
            ->assertSee('alt="Tarihi yapı"', false);

        $data['blocks'][1]['data']['filename'] = 'Ahşap Mezar';
        $this->patch(route('posts.update', $post), [
            'title' => $post->title, 'excerpt' => $post->excerpt, 'channel_id' => $channel->id,
            'body' => json_encode($data), 'cover_filename' => 'Yeni Kapak',
        ])->assertRedirect();
        $this->assertSame($newCover, $post->fresh()->cover_image);
        $this->assertSame($newFirst, $post->fresh()->media[0]);
    }

    public function test_seo_rename_preserves_original_if_another_post_still_references_it(): void
    {
        Storage::fake('public');
        $author = User::factory()->create();
        $channel = Channel::create(['name' => 'Ortak görsel', 'slug' => 'ortak-gorsel', 'is_active' => true]);
        $path = 'posts/gallery/shared.png';
        Storage::disk('public')->put($path, 'image');
        $post = $this->createPost($channel, [
            'user_id' => $author->id, 'title' => 'Ortak görsel düzenleme', 'slug' => 'ortak-gorsel-duzenleme',
            'media' => [$path],
        ]);
        $other = $this->createPost($channel, ['cover_image' => 'storage/'.$path]);
        $this->actingAs($author)->patch(route('posts.update', $post), [
            'title' => $post->title, 'excerpt' => $post->excerpt, 'channel_id' => $channel->id,
            'body' => json_encode(['blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Fotoğraf']],
                ['type' => 'postImage', 'data' => ['path' => $path, 'filename' => 'Yeni isim']],
            ]]),
        ])->assertRedirect();
        $newPath = $post->fresh()->media[0];
        $this->assertNotSame($path, $newPath);
        Storage::disk('public')->assertExists([$path, $newPath]);
        $this->assertSame('storage/'.$path, $other->fresh()->cover_image);
    }

    public function test_uploaded_gallery_images_render_inside_post_body(): void
    {
        Storage::fake('public');
        $author = User::factory()->create();
        $channel = Channel::create(['name' => 'Galeri', 'slug' => 'galeri', 'is_active' => true]);
        $this->actingAs($author)->post(route('posts.store'), [
            'title' => 'Görselli gönderi',
            'excerpt' => 'Görselli gönderi.',
            'body' => json_encode(['blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Önceki paragraf']],
                ['type' => 'postGallery', 'data' => []],
                ['type' => 'paragraph', 'data' => ['text' => 'Sonraki paragraf']],
            ]]),
            'channel_id' => $channel->id,
            'media' => [UploadedFile::fake()->image('first.png'), UploadedFile::fake()->image('second.png')],
        ])->assertRedirect();

        $post = Post::query()->where('title', 'Görselli gönderi')->firstOrFail();
        $this->assertCount(2, $post->media);
        $response = $this->get(route('posts.show', $post))->assertOk()
            ->assertSeeInOrder(['<p>Önceki paragraf</p>', 'class="post-inline-gallery"', '<p>Sonraki paragraf</p>'], false);
        $this->assertSame(1, substr_count($response->getContent(), 'class="post-inline-gallery"'));
        $post->update(['body' => "Eski ilk paragraf.\n\nEski ikinci paragraf."]);
        $this->get(route('posts.show', $post))->assertOk()
            ->assertSeeInOrder(['<p>Eski ilk paragraf.</p>', 'class="post-inline-gallery"', '<p>Eski ikinci paragraf.</p>'], false);
        foreach ($post->media as $path) {
            Storage::disk('public')->assertExists($path);
            $response->assertSee('src="'.asset('storage/'.$path).'"', false);
        }
    }

    public function test_thumbnail_sorting_persists_mixed_gallery_order_without_losing_image_metadata(): void
    {
        Storage::fake('public');
        $author = User::factory()->create();
        $channel = Channel::create(['name' => 'Galeri', 'slug' => 'galeri-siralama', 'is_active' => true]);
        $first = 'posts/gallery/first.png';
        $second = 'posts/gallery/second.png';
        Storage::disk('public')->put($first, 'image');
        Storage::disk('public')->put($second, 'image');
        $post = $this->createPost($channel, [
            'user_id' => $author->id,
            'title' => 'Görsel sıralama',
            'media' => [$first, $second],
        ]);

        $this->actingAs($author)->get(route('posts.edit', $post))->assertOk()
            ->assertSee('name="gallery_order_changed"', false);

        $this->patch(route('posts.update', $post), [
            'title' => $post->title, 'excerpt' => 'Özet', 'channel_id' => $channel->id,
            'gallery_order_changed' => '1',
            'media' => [UploadedFile::fake()->image('new.png')],
            'body' => json_encode(['blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'İlk paragraf']],
                ['type' => 'postImage', 'data' => ['path' => $second, 'alt' => 'İkinci görsel', 'isAdult' => true]],
                ['type' => 'paragraph', 'data' => ['text' => 'Ara paragraf']],
                ['type' => 'postImage', 'data' => ['uploadIndex' => 0, 'caption' => 'Yeni görsel']],
                ['type' => 'postImage', 'data' => ['path' => $first, 'alt' => 'İlk görsel']],
                ['type' => 'postImage', 'data' => ['path' => 'posts/gallery/not-owned.png']],
            ]]),
        ])->assertRedirect(route('posts.show', $post));

        $post->refresh();
        $this->assertCount(3, $post->media);
        $this->assertSame($second, $post->media[0]);
        $this->assertSame($first, $post->media[2]);
        Storage::disk('public')->assertExists($post->media);
        $this->assertSame(array_map(fn ($path) => asset('storage/'.$path), $post->media), $post->galleryImageUrls());
        $blocks = json_decode($post->body, true)['blocks'];
        $this->assertSame('İkinci görsel', $blocks[1]['data']['alt']);
        $this->assertTrue($blocks[1]['data']['isAdult']);
        $this->assertSame('Ara paragraf', $blocks[2]['data']['text']);
        $this->assertSame($post->media[1], $blocks[3]['data']['path']);
        $this->assertSame('Yeni görsel', $blocks[3]['data']['caption']);
        $this->assertSame('İlk görsel', $blocks[4]['data']['alt']);
        $this->assertCount(5, $blocks);
    }

    public function test_post_edit_deletes_removed_local_images_but_keeps_shared_and_unselected_files(): void
    {
        Storage::fake('public');
        $author = User::factory()->create();
        $channel = Channel::create([
            'name' => 'Galeri',
            'slug' => 'galeri',
            'is_active' => true,
        ]);
        $deleted = 'posts/gallery/delete.png';
        $kept = 'posts/gallery/keep.png';
        $shared = 'posts/gallery/shared.png';
        $cover = 'posts/cover.png';
        $unrelated = 'comments/protected.png';
        foreach ([$deleted, $kept, $shared, $cover, $unrelated] as $path) {
            Storage::disk('public')->put($path, 'image');
        }
        $post = $this->createPost($channel, [
            'user_id' => $author->id,
            'title' => 'Galeri yazısı',
            'slug' => 'galeri-yazisi',
            'cover_image' => $cover,
            'media' => [$deleted, $kept, $shared, $unrelated],
        ]);
        $this->createPost($channel, ['cover_image' => 'storage/'.$shared]);

        $this->actingAs($author)->get(route('posts.edit', $post))
            ->assertOk()
            ->assertSee('data-existing-image-remove', false)
            ->assertSee('type="hidden" name="remove_media[]"', false);

        // An invalid save must not delete any files.
        $this->patch(route('posts.update', $post), ['remove_media' => [$deleted]])
            ->assertSessionHasErrors('title');
        Storage::disk('public')->assertExists($deleted);

        $this->patch(route('posts.update', $post), [
            'title' => $post->title,
            'excerpt' => $post->excerpt,
            'body' => $post->body,
            'channel_id' => $channel->id,
            'remove_cover' => '1',
            'remove_media' => [$deleted, $shared, $unrelated, 'posts/gallery/not-owned.png'],
        ])->assertRedirect(route('posts.show', $post));

        $post->refresh();
        $this->assertSame([$kept], $post->media);
        $this->assertNull($post->cover_image);
        Storage::disk('public')->assertMissing($deleted);
        Storage::disk('public')->assertMissing($cover);
        Storage::disk('public')->assertExists($kept);
        Storage::disk('public')->assertExists($shared);
        Storage::disk('public')->assertExists($unrelated);
    }

    public function test_only_administrators_can_create_categories(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->get('/channels/create')
            ->assertForbidden();
        $this->post('/channels', ['name' => 'Üye kategorisi'])
            ->assertForbidden();
        $this->assertDatabaseMissing('channels', ['name' => 'Üye kategorisi']);

        Channel::create([
            'name' => 'Mevcut kategori',
            'slug' => 'mevcut-kategori',
            'is_active' => true,
        ]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get('/channels')
            ->assertOk()
            ->assertSee('subscriptions__section', false)
            ->assertSee('subscriptions__channels', false)
            ->assertSee('subchannel__name', false)
            ->assertSee(route('channels.create'), false);

        $this->get('/channels/create')
            ->assertOk()
            ->assertSee('action="'.route('channels.store').'"', false)
            ->assertSee('Kategori oluştur')
            ->assertSee('subscriptions__section', false)
            ->assertSee('setting__list-item', false);

        $this->post('/channels', [
            'name' => 'Film ve Dizi',
            'description' => 'Sinema ve televizyon üzerine.',
        ])->assertRedirect('/channels/film-ve-dizi');

        $this->assertDatabaseHas('channels', [
            'name' => 'Film ve Dizi',
            'slug' => 'film-ve-dizi',
            'description' => 'Sinema ve televizyon üzerine.',
            'is_active' => true,
        ]);
    }

    public function test_adult_posts_stay_in_the_feed_but_open_only_for_members_who_enable_them(): void
    {
        $channel = Channel::create([
            'name' => 'Yetişkin',
            'slug' => 'yetiskin',
            'is_active' => true,
        ]);
        $post = $this->createPost($channel, [
            'title' => 'Kısıtlı içerik',
            'slug' => 'kisitleme-icerik',
            'body' => 'Yetişkin yazı metni.',
            'is_adult' => true,
        ]);

        // Akışta kalır (görseli bulanık, bkz. AdultContentFeedTest); yazının kendisi kapalı.
        $this->get('/')
            ->assertOk()
            ->assertSee($post->title);
        $this->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('18+ content')
            ->assertDontSee('Yetişkin yazı metni.');
        $this->assertDatabaseHas('posts', ['id' => $post->id, 'views' => 0]);

        $user = User::factory()->create(['show_adult_content' => true]);
        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee($post->title);
        $this->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Yetişkin yazı metni.');
        $this->assertDatabaseHas('posts', ['id' => $post->id, 'views' => 1]);
    }

    public function test_unapproved_advertisements_never_appear_in_public_posts_comments_or_teasers(): void
    {
        $owner = User::factory()->create();
        $commenter = User::factory()->create();
        $channel = Channel::create([
            'name' => 'Reklam görünürlük kanalı',
            'slug' => 'reklam-gorunurluk-kanali',
            'is_active' => true,
        ]);

        $pendingAd = Advertisement::create([
            'user_id' => $owner->id,
            'title' => 'Gizli bekleyen reklam',
            'description' => 'Onaylanmadan görünmemesi gereken reklam açıklaması.',
            'target_url' => 'https://example.com/pending',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'status' => 'pending',
            'billing_type' => 'free',
            'payment_status' => 'pending',
        ]);
        $pendingPost = $pendingAd->post()->firstOrFail();
        $pendingPost->update(['channel_id' => $channel->id]);
        Comment::create([
            'post_id' => $pendingPost->id,
            'user_id' => $commenter->id,
            'body' => 'Bekleyen reklamın gizli yorumu.',
        ]);

        $approvedAd = Advertisement::create([
            'user_id' => $owner->id,
            'title' => 'Onaylı reklam görünür',
            'description' => 'Yönetici onayından geçmiş reklam.',
            'target_url' => 'https://example.com/approved',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'status' => 'approved',
            'billing_type' => 'free',
            'payment_status' => 'pending',
        ]);
        $approvedPost = $approvedAd->post()->firstOrFail();
        $approvedPost->update(['channel_id' => $channel->id]);
        Comment::create([
            'post_id' => $approvedPost->id,
            'user_id' => $commenter->id,
            'body' => 'Onaylı reklamın yorumu.',
        ]);

        $this->assertDatabaseHas('posts', [
            'id' => $pendingPost->id,
            'is_published' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Gizli bekleyen reklam')
            ->assertSee('Onaylı reklam görünür');

        // Eski adres 5 Aralık 2026'dan beri (f09c3374) son yazılar sayfasına kalıcı yönlenir.
        $this->get('/last-posts.html')->assertStatus(301)->assertRedirect(route('posts.latest'));
        $this->get(route('posts.latest'))
            ->assertOk()
            ->assertDontSee('Gizli bekleyen reklam')
            ->assertSee('Onaylı reklam görünür');

        // Son yorumlar yalnızca üyelere açık; ziyaretçi girişe yönlenir.
        $this->get('/last-comments.html')->assertRedirect(route('login'));
        $this->get(route('comments.latest'))->assertRedirect(route('login'));

        $this->get(route('channels.show', $channel))
            ->assertOk()
            ->assertDontSee('Gizli bekleyen reklam')
            ->assertDontSee('Bekleyen reklamın gizli yorumu.')
            ->assertSee('Onaylı reklam görünür');

        $this->get(route('profiles.show', $owner))
            ->assertOk()
            ->assertDontSee('Gizli bekleyen reklam')
            ->assertDontSee('Bekleyen reklamın gizli yorumu.')
            ->assertSee('Onaylı reklam görünür');

        $this->actingAs($owner)
            ->get(route('profiles.show', $owner))
            ->assertOk()
            ->assertDontSee('Gizli bekleyen reklam')
            ->assertDontSee('Bekleyen reklamın gizli yorumu.');

        $this->actingAs($commenter)->get(route('comments.latest'))
            ->assertOk()
            ->assertDontSee('Bekleyen reklamın gizli yorumu.')
            ->assertSee('Onaylı reklamın yorumu.');

        $this->get(route('posts.show', $pendingPost))->assertNotFound();
    }

    public function test_channel_feed_uses_shared_repost_card_spacing(): void
    {
        $channel = Channel::create(['name' => 'Kart düzeni', 'slug' => 'kart-duzeni', 'is_active' => true]);
        $post = $this->createPost($channel, ['title' => 'Kategori kartı', 'excerpt' => 'Kart açıklaması']);

        $this->get(route('channels.show', $channel))->assertOk()
            ->assertSee('<article class="card post">', false)
            ->assertSee('class="post__short-title-text">'.$post->title.'</span>', false)
            ->assertSee('class="post__footer card-body"', false)
            ->assertSee('class="post__options card-body"', false)
            ->assertSee('class="post-publication-meta"', false);
    }

    public function test_channel_pages_only_show_active_channels_and_published_posts(): void
    {
        $channel = Channel::create([
            'name' => 'Tasarım',
            'slug' => 'tasarim',
            'is_active' => true,
        ]);
        Channel::create([
            'name' => 'Gizli kanal',
            'slug' => 'gizli-kanal',
            'is_active' => false,
        ]);
        $published = $this->createPost($channel, [
            'title' => 'Tasarım yazısı',
            'slug' => 'tasarim-yazisi',
        ]);
        $this->createPost($channel, [
            'title' => 'Taslak yazı',
            'slug' => 'tasarim-taslagi',
            'is_published' => false,
        ]);

        $this->get('/channels')
            ->assertOk()
            ->assertSee('Tasarım')
            ->assertSee('<ul class="subscriptions__channels">', false)
            ->assertDontSee('<article class="card post">', false)
            ->assertDontSee('Gizli kanal');

        $this->get('/channels/tasarim')
            ->assertOk()
            ->assertSee('channel-page__content', false)
            ->assertSee('channel__posts', false)
            ->assertSee($published->title)
            ->assertDontSee('Taslak yazı');

        $this->get('/channels/gizli-kanal')->assertNotFound();
    }

    public function test_only_administrators_can_open_the_filament_panel(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_administrators_can_update_the_site_branding_from_filament(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(SiteBranding::class)
            ->set('data.brand_name', 'Yeni Marka')
            ->call('save')
            ->assertHasNoErrors();

        $this->post(route('admin.site-branding.logo.update'), [
            'logo' => UploadedFile::fake()->createWithContent(
                'logo.svg',
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 30"><path id="wordmark" d="M0 0h100v30H0z" fill="#106CFF"/><use href="#wordmark"/></svg>',
            )->mimeType('image/svg+xml'),
        ])->assertRedirect(route('filament.admin.pages.site-branding'))
            ->assertSessionHas('status', 'Logo başarıyla güncellendi.');

        $settings = SiteSetting::current();

        $this->assertSame('Yeni Marka', $settings->brand_name);
        $this->assertNotEmpty($settings->brand_logo_path);
        $this->assertSame('/site-branding/logo', $settings->brandLogoUrl());
        Storage::disk('public')->assertExists($settings->brand_logo_path);
        $this->assertStringContainsString('<use href="#wordmark"', Storage::disk('public')->get($settings->brand_logo_path));

        $this->get(route('filament.admin.pages.site-branding'))
            ->assertOk()
            ->assertSee($settings->brandLogoUrl())
            ->assertSee('Logo başarıyla güncellendi.');

        $this->get('/')
            ->assertOk()
            ->assertSee('Yeni Marka')
            ->assertSee($settings->brandLogoUrl())
            ->assertSee('logo-icon--custom')
            ->assertSee('class="logo-text">Yeni Marka</span>', false)
            ->assertSee('onerror=', false);
        $this->get($settings->brandLogoUrl())
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertSee('<svg', false);
    }

    public function test_administrators_can_upload_favicon_used_on_the_site_and_admin_panel(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(SiteBranding::class)
            ->assertSee('Sekme simgesi')
            ->assertSee('Site logosu')
            ->assertSee('Logoyu düzenle')
            ->assertSee('brand-logo-upload-modal')
            ->assertSee('Yeni logo dosyası');

        $this->post(route('admin.site-branding.favicon.update'), [
            'favicon' => UploadedFile::fake()->image('favicon.png', 64, 64),
        ])->assertRedirect();

        $settings = SiteSetting::current();
        $this->assertNotEmpty($settings->favicon_path);
        $this->assertSame('image/png', $settings->faviconMimeType());
        Storage::disk('public')->assertExists($settings->favicon_path);

        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.$settings->faviconUrl().'"', false)
            ->assertSee('type="image/png"', false);
        $this->get($settings->faviconUrl())
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->get('/admin')
            ->assertOk()
            ->assertSee($settings->faviconUrl());
    }

    public function test_administrators_can_edit_footer_year_and_social_links(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(SiteBranding::class)
            ->set('data.brand_name', 'Repost Plus')
            ->set('data.footer_year', 2030)
            ->set('data.instagram_url', 'https://instagram.com/repost')
            ->set('data.telegram_url', 'https://t.me/repost')
            ->set('data.threads_url', 'https://threads.net/@repost')
            ->call('save')
            ->assertHasNoErrors();

        $this->get('/')
            ->assertOk()
            ->assertSee('Repost Plus &copy;&nbsp;2030', false)
            ->assertSee('href="https://instagram.com/repost"', false)
            ->assertSee('href="https://t.me/repost"', false)
            ->assertSee('href="https://threads.net/@repost"', false);
    }

    public function test_svg_logo_sanitizer_removes_executable_and_external_content(): void
    {
        $svg = app(SvgSanitizer::class)->sanitize(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10" onload="alert(1)"><script>alert(1)</script><path d="M0 0h10v10z" fill="#106CFF" onclick="alert(1)"/><image href="https://example.com/image.png"/></svg>',
        );

        $this->assertStringContainsString('<path', $svg);
        $this->assertStringNotContainsString('<script', $svg);
        $this->assertStringNotContainsString('<image', $svg);
        $this->assertStringNotContainsString('onload', $svg);
        $this->assertStringNotContainsString('onclick', $svg);
        $this->assertStringNotContainsString('https://example.com', $svg);
    }

    public function test_svg_sanitizer_preserves_safe_references_and_embedded_raster_images(): void
    {
        $svg = app(SvgSanitizer::class)->sanitize(
            '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 10 10"><defs><g id="mark"><path d="M0 0h10v10z"/></g></defs><use xlink:href="#mark"/><image xlink:href="data:image/png;base64,iVBORw0KGgo="/><use href="https://example.com/logo.svg#mark"/></svg>',
        );

        $this->assertStringContainsString('<use href="#mark"', $svg);
        $this->assertStringContainsString('href="data:image/png;base64,iVBORw0KGgo="', $svg);
        $this->assertStringNotContainsString('https://example.com', $svg);
    }

    public function test_svg_sanitizer_rejects_logos_without_visible_artwork(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        app(SvgSanitizer::class)->sanitize(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><defs><clipPath id="clip"><path d="M0 0h10v10z"/></clipPath></defs><g/></svg>',
        );
    }

    public function test_administrators_can_upload_sanitized_svg_logos(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $svgUpload = UploadedFile::fake()->createWithContent(
            'logo.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10" onload="alert(1)"><script>alert(1)</script><path d="M0 0h10v10z"/></svg>',
        )->mimeType('image/svg+xml');

        $this->post(route('admin.site-branding.logo.update'), [
            'logo' => $svgUpload,
        ])->assertRedirect();

        $logoPath = SiteSetting::current()->brand_logo_path;
        Storage::disk('public')->assertExists($logoPath);

        $storedSvg = Storage::disk('public')->get($logoPath);
        $this->assertStringContainsString('<path', $storedSvg);
        $this->assertStringNotContainsString('<script', $storedSvg);
        $this->assertStringNotContainsString('onload', $storedSvg);

        $this->get('/')
            ->assertOk()
            ->assertSee(SiteSetting::current()->brandLogoUrl())
            ->assertSee('logo-icon--custom')
            ->assertSee('class="logo-text">Repost</span>', false)
            ->assertSee('onerror=', false);

        $this->get('/')
            ->assertOk()
            ->assertSee(SiteSetting::current()->brandLogoUrl())
            ->assertSee('logo-icon--custom')
            ->assertSee('class="logo-text">Repost</span>', false)
            ->assertSee('onerror=', false);
    }

    public function test_non_administrators_cannot_upload_a_site_logo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->post(route('admin.site-branding.logo.update'), [
                'logo' => UploadedFile::fake()->image('logo.png'),
            ])
            ->assertForbidden();

        $this->post(route('admin.site-branding.favicon.update'), [
            'favicon' => UploadedFile::fake()->image('favicon.png'),
        ])->assertForbidden();

        $this->assertDatabaseMissing('site_settings', ['id' => 1]);
        Storage::disk('public')->assertDirectoryEmpty('site-branding');
    }

    public function test_admin_grant_command_promotes_an_existing_account_after_confirmation(): void
    {
        $user = User::factory()->create([
            'email' => 'promote@example.com',
            'is_admin' => false,
        ]);

        $this->artisan('admin:grant', ['email' => $user->email])
            ->expectsConfirmation('promote@example.com hesabına Filament yönetici erişimi verilsin mi?', 'yes')
            ->expectsOutputToContain('Yönetici erişimi verildi.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_admin' => true,
        ]);
    }

    public function test_admin_grant_command_does_not_promote_an_account_without_confirmation(): void
    {
        $user = User::factory()->create([
            'email' => 'not-promoted@example.com',
            'is_admin' => false,
        ]);

        $this->artisan('admin:grant', ['email' => $user->email])
            ->expectsConfirmation('not-promoted@example.com hesabına Filament yönetici erişimi verilsin mi?', 'no')
            ->expectsOutputToContain('İşlem iptal edildi.')
            ->assertExitCode(1);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_admin' => false,
        ]);
    }

    public function test_admin_grant_command_requires_an_existing_user(): void
    {
        $this->artisan('admin:grant', ['email' => 'missing@example.com'])
            ->expectsOutputToContain('Bu e-posta adresiyle kayıtlı bir kullanıcı bulunamadı.')
            ->assertExitCode(1);
    }

    public function test_administrators_can_open_post_and_channel_creation_forms(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $this->get('/admin/posts/create')
            ->assertOk()
            ->assertSee('Başlık');

        $this->get('/admin/channels/create')
            ->assertOk()
            ->assertSee('Kanal adı');
    }

    public function test_admin_dashboard_shows_repost_management_overview(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->createPost(
            Channel::create([
                'name' => 'Panel kanalı',
                'slug' => 'panel-kanali',
                'is_active' => true,
            ]),
            [
                'title' => 'Panel taslağı',
                'slug' => 'panel-taslagi',
                'is_published' => false,
            ],
        );

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('<h3 class="od-section-title">Genel durum</h3>', false)
            ->assertSee('Üyeler')
            ->assertSee('Taslaklar')
            ->assertSee('Kanallar');
    }

    public function test_admins_can_open_comment_moderation_pages(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $channel = Channel::create([
            'name' => 'Yorum kanalı',
            'slug' => 'yorum-kanali',
            'is_active' => true,
        ]);
        $post = $this->createPost($channel, [
            'title' => 'Yorum yazısı',
            'slug' => 'yorum-yazisi',
        ]);
        $commenter = User::factory()->create();
        Comment::create([
            'post_id' => $post->id,
            'user_id' => $commenter->id,
            'body' => 'Yönetilecek yorum.',
        ]);

        $this->actingAs($admin)
            ->get('/admin/comments')
            ->assertOk()
            ->assertSee('Yorumlar');

        $this->get('/admin/comments/create')
            ->assertOk()
            ->assertSee('Yorum')
            ->assertSee('Yazı')
            ->assertSee('Yazar');
    }

    private function createPost(Channel $channel, array $attributes = []): Post
    {
        return Post::create([
            'channel_id' => $channel->id,
            'title' => 'Örnek yazı',
            'slug' => 'ornek-yazi-'.fake()->unique()->numerify('###'),
            'excerpt' => 'Kısa açıklama',
            'body' => 'Yazı metni',
            'tags' => ['örnek'],
            'is_published' => true,
            'published_at' => now()->subMinute(),
            ...$attributes,
        ]);
    }
}
