<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Support\SchemaFeatures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReelSoundTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SchemaFeatures::flush();
        Storage::fake('public');
        config(['redesign.enabled' => true]);
    }

    private function video(array $attributes = []): Post
    {
        static $n = 0;
        $n++;

        return Post::query()->create($attributes + [
            'user_id' => User::factory()->create()->id, 'title' => 'Sesli video '.$n, 'slug' => 'sesli-video-'.$n, 'excerpt' => 'özet', 'body' => '{"blocks":[]}',
            'video_path' => 'posts/videos/'.$n.'.mp4', 'is_published' => true, 'published_at' => now()->subHour(),
        ])->fresh();
    }

    private function file(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'ses').'.mp4';
        file_put_contents($path, "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\0", 64));

        return new UploadedFile($path, 'video.mp4', null, null, true);
    }

    public function test_a_member_uses_the_sound_of_another_video(): void
    {
        $source = $this->video();
        $this->get(route('reels.index'))->assertOk()->assertSee('data-sayfa="'.route('reels.sound', $source->id).'"', false);
        $this->get(route('reels.sound', $source->id))->assertOk()->assertSee('Bu sesi kullan')->assertDontSee('data-rs-form', false);

        $member = User::factory()->create();
        $this->actingAs($member)->get(route('reels.sound', $source->id))->assertOk()->assertSee('data-rs-form', false);
        $this->postJson(route('reels.sound.store', $source->id), ['title' => 'Eksik'])->assertUnprocessable();
        $response = $this->postJson(route('reels.sound.store', $source->id), ['title' => 'Benim videom', 'video_file' => $this->file()])->assertCreated();

        $new = Post::query()->where('title', 'Benim videom')->sole();
        $this->assertSame($source->id, $new->sound_post_id);
        $this->assertSame(route('reels.index', ['r' => 'post-'.$new->id]), $response->json('redirect'));
        $this->get(route('reels.index'))->assertSee('data-ses="'.asset('storage/'.$source->video_path).'"', false);
        $this->get(route('posts.show', $new))->assertOk()->assertSee('data-ses="'.asset('storage/'.$source->video_path).'"', false)->assertSee('video-sesi.js');
        $this->get(route('reels.sound', $source->id))->assertSee('2 video')->assertSee('r=post-'.$new->id);
        // Ses başkasınınsa o videonun kendisi yeni bir ses sayılmaz.
        $this->get(route('reels.sound', $new->id))->assertNotFound();

        // Asıl video kalkınca kullanan video sessiz kalır, kendi sesi ortaya çıkmaz.
        $source->delete();
        $this->get(route('reels.index'))->assertSee('data-ses=""', false)->assertSee('Ses kaldırıldı');
    }

    public function test_owner_controls_reuse_and_private_sounds_stay_private(): void
    {
        $source = $this->video();
        $member = User::factory()->create();
        $this->actingAs($member)->post(route('reels.sound.permission', $source->id), ['allow' => 0])->assertForbidden();
        $this->actingAs($source->user)->post(route('reels.sound.permission', $source->id), ['allow' => 0])->assertRedirect();
        $this->assertFalse($source->fresh()->allow_sound_reuse);
        $this->actingAs($member)->postJson(route('reels.sound.store', $source->id), ['title' => 'X', 'video_file' => $this->file()])->assertForbidden();
        $this->get(route('reels.sound', $source->id))->assertOk()->assertDontSee('data-rs-form', false)->assertSee('izin vermiyor');

        $this->get(route('reels.sound', $this->video(['audience' => 'friends'])->id))->assertNotFound();
        $this->get(route('reels.sound', $this->video(['is_adult' => true])->id))->assertNotFound();
        $this->get(route('reels.sound', $this->video(['is_published' => false])->id))->assertNotFound();

        $blocked = $this->video();
        $blocked->user->blockedUsers()->attach($member->id);
        $this->postJson(route('reels.sound.store', $blocked->id), ['title' => 'X', 'video_file' => $this->file()])->assertForbidden();
    }

    public function test_a_sound_cannot_be_forged_through_the_normal_form(): void
    {
        $source = $this->video(['audience' => 'friends']);
        $this->actingAs(User::factory()->create())->post(route('posts.store'), ['title' => 'Normal', 'excerpt' => 'özet', 'body' => '{"blocks":[]}', 'sound_post_id' => $source->id, 'reel_sound_id' => $source->id])->assertSessionHasNoErrors();
        $this->assertNull(Post::query()->where('title', 'Normal')->sole()->sound_post_id);
    }
}
