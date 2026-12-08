<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use App\Models\User;
use App\Jobs\DeliverUserNotification;
use App\Services\PostCollaboration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class PostCollaborationTest extends TestCase
{
    use RefreshDatabase;

    private function postFor(User $owner): Post
    {
        return Post::withoutEvents(fn () => Post::create([
            'user_id' => $owner->id, 'title' => 'Ortak deneme',
            'slug' => 'ortak-deneme', 'excerpt' => 'Özet', 'body' => 'İçerik',
            'is_published' => true, 'is_spam' => false, 'published_at' => now()->subMinute(),
        ]));
    }

    public function test_invitation_requires_consent_and_does_not_grant_delete_permission(): void
    {
        Bus::fake([DeliverUserNotification::class]);
        $owner = User::factory()->create(['username' => 'original_writer']);
        $guest = User::factory()->create(['username' => 'guest_writer']);
        $stranger = User::factory()->create();
        $post = $this->postFor($owner);
        $this->actingAs($owner)->from(route('posts.show', $post))
            ->post(route('collaborations.invite', $post), ['collaborators' => '@guest_writer'])
            ->assertRedirect(route('posts.show', $post));
        Bus::assertDispatched(DeliverUserNotification::class);
        $this->assertFalse($post->canEdit($guest));
        $this->assertFalse($post->coauthors()->exists());
        $this->actingAs($stranger)->post(route('collaborations.respond', $post), ['decision' => 'accept'])->assertForbidden();
        $this->actingAs($guest)->from(route('collaborations.index'))
            ->post(route('collaborations.respond', $post), ['decision' => 'accept'])->assertRedirect(route('collaborations.index'));
        $this->assertTrue($post->canEdit($guest));
        $this->assertTrue($post->coauthors()->where('users.id', $guest->id)->exists());
        $this->delete(route('posts.destroy', $post))->assertForbidden();
        $this->post(route('collaborations.respond', $post), ['decision' => 'leave'])->assertRedirect();
        $this->assertFalse($post->canEdit($guest));
    }

    public function test_standard_account_limit_and_blocked_invitation(): void
    {
        $owner = User::factory()->create(['username' => 'original_writer']);
        $a = User::factory()->create(['username' => 'first_writer']);
        $b = User::factory()->create(['username' => 'second_writer']);
        $post = $this->postFor($owner);
        $this->actingAs($owner)->from(route('posts.show', $post))
            ->post(route('collaborations.invite', $post), ['collaborators' => 'first_writer,second_writer'])
            ->assertSessionHasErrors('collaborators');
        $owner->blockedUsers()->attach($a->id);
        $this->post(route('collaborations.invite', $post), ['collaborators' => 'first_writer'])
            ->assertSessionHasErrors('collaborators');
        $this->assertFalse($post->collaborators()->exists());
        $this->assertSame(1, PostCollaboration::limit($owner));
    }

    public function test_suggestions_include_verified_public_users_even_for_empty_query(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        User::factory()->create(['username' => 'sample_writer', 'name' => 'Sample Writer', 'avatar_path' => 'avatars/sample.png']);
        $blocked = User::factory()->create(['username' => 'sample_blocked']);
        User::factory()->unverified()->create(['username' => 'sample_unverified']);
        $owner->blockedUsers()->attach($blocked->id);
        $this->actingAs($owner)->getJson(route('collaborations.suggestions', ['q' => '']))
            ->assertOk()->assertJsonFragment(['username' => 'sample_writer'])
            ->assertJsonMissing(['username' => 'owner'])
            ->assertJsonMissing(['username' => 'sample_blocked'])
            ->assertJsonMissing(['username' => 'sample_unverified']);
        $this->getJson(route('collaborations.suggestions', ['q' => 'sample']))
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.avatar', asset('storage/avatars/sample.png'));
    }

    public function test_avatar_stack_uses_visible_accepted_coauthors_and_real_overflow_count(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $visible = User::factory()->count(3)->create();
        $blocked = User::factory()->create(['name' => 'Hidden coauthor']);
        $pending = User::factory()->create(['name' => 'Pending coauthor']);
        $post = $this->postFor($owner);

        foreach ($visible->concat([$blocked]) as $coauthor) {
            $post->collaborators()->attach($coauthor->id, ['accepted_at' => now()]);
        }
        $post->collaborators()->attach($pending->id);
        $viewer->blockedUsers()->attach($blocked->id);
        $this->actingAs($viewer);

        $html = view('posts._coauthors', ['post' => $post, 'avatarsOnly' => true])->render();

        $this->assertSame(2, substr_count($html, 'class="post-coauthor-avatar"'));
        $this->assertStringContainsString('class="post-coauthor-avatar-count"', $html);
        $this->assertStringContainsString('+1</span>', $html);
        $this->assertStringNotContainsString('Hidden coauthor', $html);
        $this->assertStringNotContainsString('Pending coauthor', $html);

        $channel = new Channel(['name' => 'Example channel', 'slug' => 'example-channel', 'image_path' => 'channels/example.png']);
        $post->setRelation('channel', $channel);
        $channelHtml = view('posts._coauthors', ['post' => $post, 'avatarsOnly' => true])->render();
        $this->assertStringContainsString('class="post-coauthor-channel"', $channelHtml);
        $this->assertStringContainsString(asset('storage/channels/example.png'), $channelHtml);
        $this->assertStringContainsString(route('channels.show', $channel), $channelHtml);
        $this->assertGreaterThan(strpos($channelHtml, 'class="post-coauthor-avatar-count"'), strpos($channelHtml, 'class="post-coauthor-channel"'));

        $labels = view('posts._coauthors', ['post' => $post])->render();
        foreach ($visible as $coauthor) {
            $this->assertStringContainsString(route('profiles.show', $coauthor), $labels);
        }
        $this->assertStringNotContainsString('Ortak gönderi', $labels);
        $this->assertStringNotContainsString('>ve<', $labels);
        $this->assertSame(3, substr_count($labels, 'class="post-coauthor-divider"'));
        $this->assertStringNotContainsString('<img', $labels);
    }

    public function test_coauthor_byline_shows_each_users_own_active_pro_and_verification_badges(): void
    {
        $owner = User::factory()->create();
        $pro = User::factory()->create();
        $pro->forceFill(['pro_until' => now()->addDay(), 'is_company' => false, 'is_verified' => true, 'verification_status' => 'approved'])->save();
        $company = User::factory()->create();
        $company->forceFill(['is_company' => true, 'is_company_verified' => true, 'pro_until' => now()->subDay()])->save();
        $plain = User::factory()->create();
        $plain->forceFill(['is_company' => false, 'is_verified' => false, 'pro_until' => null])->save();
        $post = $this->postFor($owner);

        $render = fn ($user) => view('posts._coauthors', ['post' => $post, 'coauthorList' => collect([$user])])->render();

        $proHtml = $render($pro);
        $this->assertStringContainsString('class="pro-r"', $proHtml);
        $this->assertStringContainsString('Doğrulanmış profil', $proHtml);

        $companyHtml = $render($company);
        $this->assertStringContainsString('company-verify.svg', $companyHtml);
        $this->assertStringNotContainsString('class="pro-r"', $companyHtml);

        $plainHtml = $render($plain);
        $this->assertStringNotContainsString('class="pro-r"', $plainHtml);
        $this->assertStringNotContainsString('Doğrulanmış profil', $plainHtml);
        $this->assertStringNotContainsString('company-verify.svg', $plainHtml);
    }
}
