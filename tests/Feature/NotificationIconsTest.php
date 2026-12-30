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

        $this->assertStringNotContainsString('data-bild-grup', $html);

        $user->notifications()->delete();
        $add(['category' => 'announcements', 'title' => 'Yeni yorum', 'source_key' => 'comment:5']);
        $add(['category' => 'bilinmeyen/../tur']);
        $html = view('layouts._notification-items', ['headerNotifications' => $user->notifications()->get()])->render();
        $this->assertStringContainsString('bildirim/replies.webp', $html);
        $this->assertStringContainsString('bildirim/announcements.webp', $html);
        $this->assertStringNotContainsString('bilinmeyen', $html);
    }

    public function test_same_kind_is_stacked_with_newest_in_front(): void
    {
        view()->getFinder()->prependLocation(resource_path('views/redesign'));
        $user = User::factory()->create();
        $rows = [
            ['posts', 'Yeni yazı yayınlandı', 'Birinci'], ['announcements', 'Yeni reklam başvurusu', 'Reklam A'],
            ['posts', 'Yeni yazı yayınlandı', 'İkinci'], ['announcements', 'Yeni kullanıcı şikâyeti', 'Şikâyet'],
            ['posts', 'Yeni yazı yayınlandı', 'Üçüncü'], ['announcements', 'Yeni reklam başvurusu', 'Reklam B'],
        ];
        foreach ($rows as $i => [$category, $title, $message]) {
            $user->notifications()->forceCreate(['id' => (string) Str::uuid(), 'type' => 'test', 'notifiable_id' => $user->id, 'notifiable_type' => $user->getMorphClass(),
                'data' => compact('category', 'title', 'message'), 'read_at' => $i === 0 ? now() : null, 'created_at' => now()->subMinutes($i)]);
        }
        $list = $user->notifications()->latest()->paginate(30);
        $html = view('layouts._notification-items', ['headerNotifications' => $list])->render();

        $this->assertSame(2, substr_count($html, 'data-bild-grup='));
        $this->assertSame(6, substr_count($html, 'notification-item__actions-menu'));
        $this->assertMatchesRegularExpression('/2 bildirim daha\s*<i>2 yeni/u', $html);
        $order = array_map(fn ($text) => strpos($html, $text), ['Birinci', 'İkinci', 'Üçüncü', 'Reklam A', 'Reklam B', 'Şikâyet']);
        $sorted = $order;
        sort($sorted);
        $this->assertSame($sorted, $order);
    }
}
