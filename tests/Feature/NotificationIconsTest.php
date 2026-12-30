<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationIconsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_category_shows_its_3d_image(): void
    {
        view()->getFinder()->prependLocation(resource_path('views/redesign'));
        $user = User::factory()->create();
        $add = fn (array $data) => $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => $data + ['title' => 'Başlık', 'message' => 'Metin']]);
        $categories = ['replies', 'likes', 'posts', 'announcements', 'followers', 'messages', 'mentions', 'security'];
        foreach ($categories as $category) $add(['category' => $category]);
        $html = view('layouts._notification-items', ['headerNotifications' => $user->notifications()->get()])->render();
        foreach ($categories as $category) {
            $this->assertStringContainsString("assets/redesign/bildirim/{$category}.webp", $html);
            $this->assertFileExists(public_path("assets/redesign/bildirim/{$category}.webp"));
        }

        $user->notifications()->delete();
        $add(['category' => 'announcements', 'title' => 'Yeni yorum', 'source_key' => 'comment:5']);
        $add(['category' => 'bilinmeyen/../tur']);
        $html = view('layouts._notification-items', ['headerNotifications' => $user->notifications()->get()])->render();
        $this->assertStringContainsString('bildirim/replies.webp', $html);
        $this->assertStringContainsString('bildirim/announcements.webp', $html);
        $this->assertStringNotContainsString('bilinmeyen', $html);
    }
}
