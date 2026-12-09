<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\Channel;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecommendationsAdvertisementTest extends TestCase
{
    use RefreshDatabase;

    public function test_recommendations_placement_is_independent_and_precedes_similar_posts(): void
    {
        $author = User::factory()->create();
        $channel = Channel::create(['name' => 'Öneriler', 'slug' => 'oneriler-test', 'is_active' => true]);
        $posts = collect(['first', 'second'])->map(fn ($slug) => Post::create([
            'user_id' => $author->id, 'channel_id' => $channel->id,
            'title' => 'Örnek yazı '.$slug, 'slug' => 'recommendations-'.$slug,
            'excerpt' => 'Özet', 'body' => 'Normal içerik', 'is_published' => true,
            'is_spam' => false, 'is_adult' => false, 'audience' => 'public', 'published_at' => now()->subMinute(),
        ]));
        $ad = Advertisement::create([
            'user_id' => $author->id, 'title' => 'Öneri reklamı', 'description' => 'Kampanya açıklaması',
            'target_url' => 'https://example.com', 'button_text' => 'İncele',
            'status' => 'approved', 'billing_type' => 'free', 'payment_status' => 'pending',
            'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(),
            'show_in_feed' => false, 'show_above_header' => false, 'show_in_sidebar_widget' => false,
            'show_above_recommendations' => true,
        ]);

        config(['redesign.enabled' => true]);
        $url = route('posts.show', $posts->first());
        $this->get($url)->assertOk()->assertSeeInOrder(['id="recommendations-ad"', 'id="r6-benzer"'], false)
            ->assertSee('Öneri reklamı')->assertDontSee('id="r6HeaderAd"', false);
        $this->get('/')->assertOk()->assertDontSee('id="recommendations-ad"', false);

        $ad->update(['show_above_recommendations' => false]);
        $this->get($url)->assertOk()->assertDontSee('id="recommendations-ad"', false);
    }
}
