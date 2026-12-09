<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostPinTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_pin_one_post_and_unpin_it(): void
    {
        $owner = User::factory()->create();
        $first = Post::create(['user_id' => $owner->id, 'title' => 'First', 'slug' => 'first-pin-test', 'excerpt' => 'Text', 'body' => 'Text', 'is_published' => true, 'published_at' => now()->subMinute()]);
        $second = Post::create(['user_id' => $owner->id, 'title' => 'Second', 'slug' => 'second-pin-test', 'excerpt' => 'Text', 'body' => 'Text', 'is_published' => true, 'published_at' => now()->subMinute()]);
        $this->actingAs(User::factory()->create())->post(route('posts.pin', $first))->assertForbidden();
        $this->actingAs($owner)->post(route('posts.pin', $first))->assertRedirect();
        $this->assertNotNull($first->fresh()->pinned_at);
        $this->post(route('posts.pin', $second))->assertRedirect();
        $this->assertNull($first->fresh()->pinned_at);
        $this->assertNotNull($second->fresh()->pinned_at);
        $this->post(route('posts.pin', $second))->assertRedirect();
        $this->assertNull($second->fresh()->pinned_at);
    }

    public function test_active_pro_can_pin_three_posts_and_replaces_the_oldest(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['pro_until' => now()->addMonth()])->save();
        $this->actingAs($owner);

        $posts = collect(range(1, 4))->map(fn ($number) => Post::create([
            'user_id' => $owner->id, 'title' => "Pro pin {$number}", 'slug' => "pro-pin-{$number}",
            'excerpt' => 'Text', 'body' => 'Text', 'is_published' => true, 'published_at' => now()->subMinute(),
        ]));

        foreach ($posts as $index => $post) {
            $this->travel(1)->seconds();
            $this->post(route('posts.pin', $post))->assertRedirect();
            $this->assertSame(min($index + 1, 3), Post::query()->where('user_id', $owner->id)->whereNotNull('pinned_at')->count());
        }

        $this->assertNull($posts[0]->fresh()->pinned_at);
        foreach ($posts->slice(1) as $post) {
            $this->assertNotNull($post->fresh()->pinned_at);
        }
        $this->post(route('posts.pin', $posts[2]))->assertRedirect();
        $this->assertNull($posts[2]->fresh()->pinned_at);
        $this->assertNotNull($posts[1]->fresh()->pinned_at);
        $this->assertNotNull($posts[3]->fresh()->pinned_at);

        $owner->forceFill(['pro_until' => now()->subDay()])->save();
        $this->post(route('posts.pin', $posts[0]))->assertRedirect();
        $this->assertSame(1, Post::query()->where('user_id', $owner->id)->whereNotNull('pinned_at')->count());
        $this->assertNotNull($posts[0]->fresh()->pinned_at);
    }

    public function test_profile_pins_are_grouped_and_coauthor_pins_do_not_count(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['pro_until' => now()->addMonth()])->save();
        $other = User::factory()->create();

        $create = function (User $author, string $slug, int $days): Post {
            return Post::create([
                'user_id' => $author->id, 'title' => $slug, 'slug' => $slug,
                'excerpt' => 'Text', 'body' => 'Text', 'is_published' => true,
                'published_at' => now()->subDays($days), 'audience' => 'public',
            ]);
        };
        $first = $create($owner, 'profile-pin-first', 5);
        $second = $create($owner, 'profile-pin-second', 4);
        $normal = $create($owner, 'profile-pin-normal', 1);
        $shared = $create($other, 'profile-pin-shared', 2);
        $shared->collaborators()->attach($owner->id, ['accepted_at' => now()]);
        $first->forceFill(['pinned_at' => now()->subMinute()])->save();
        $second->forceFill(['pinned_at' => now()])->save();
        $shared->forceFill(['pinned_at' => now()])->save();

        $this->get(route('profiles.show', $owner))->assertOk()
            ->assertViewHas('posts', function ($posts) use ($first, $second, $normal, $shared): bool {
                return $posts->pluck('id')->all() === [$second->id, $first->id, $normal->id, $shared->id]
                    && $posts->pluck('profile_is_pinned')->all() === [true, true, false, false];
            });
    }

    public function test_pin_permissions_for_coauthors_and_editorial_staff(): void
    {
        $owner = User::factory()->create();
        $post = Post::create([
            'user_id' => $owner->id, 'title' => 'Shared pin', 'slug' => 'shared-pin-permissions',
            'excerpt' => 'Text', 'body' => 'Text', 'is_published' => true,
            'published_at' => now()->subMinute(), 'audience' => 'public',
        ]);
        $coauthor = User::factory()->create(['email_verified_at' => now()]);
        $pending = User::factory()->create();
        $post->collaborators()->attach($coauthor->id, ['accepted_at' => now()]);
        $post->collaborators()->attach($pending->id);
        $this->actingAs($pending)->post(route('posts.pin', $post))->assertForbidden();
        $this->actingAs(User::factory()->create(['editorial_role' => 'author']))
            ->post(route('posts.pin', $post))->assertForbidden();

        $authorized = [
            $coauthor,
            User::factory()->create(['is_admin' => true]),
            User::factory()->create(['editorial_role' => 'moderator']),
            User::factory()->create(['editorial_role' => 'editor']),
            User::factory()->create(['editorial_role' => 'chief_editor']),
        ];
        foreach ($authorized as $actor) {
            $this->actingAs($actor)->post(route('posts.pin', $post))->assertRedirect();
            $this->assertNotNull($post->fresh()->pinned_at);
            $this->post(route('posts.pin', $post))->assertRedirect();
            $this->assertNull($post->fresh()->pinned_at);
        }
    }
}
