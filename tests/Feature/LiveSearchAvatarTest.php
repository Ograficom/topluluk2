<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveSearchAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_search_uses_uploaded_and_social_profile_images_and_channel_images(): void
    {
        User::factory()->create([
            'name' => 'Avatar Uploaded',
            'avatar_path' => 'avatars/live-upload.png',
        ]);
        $social = User::factory()->create([
            'name' => 'Avatar Social',
            'avatar_path' => null,
        ]);
        $social->socialAccounts()->create([
            'provider' => 'google',
            'provider_user_id' => 'live-search-avatar-test',
            'provider_avatar_url' => 'https://example.org/avatar-social.png',
        ]);
        Channel::query()->create([
            'name' => 'Avatar Channel',
            'slug' => 'avatar-channel',
            'is_active' => true,
            'image_path' => 'channels/live-channel.png',
        ]);

        $this->get(route('search.live', ['q' => 'Avatar']))
            ->assertOk()
            ->assertSee(asset('storage/avatars/live-upload.png'))
            ->assertSee('https://example.org/avatar-social.png')
            ->assertSee(asset('storage/channels/live-channel.png'));
    }
}
