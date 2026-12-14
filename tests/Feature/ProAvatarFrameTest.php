<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProAvatarFrameTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        \App\Support\SchemaFeatures::flush();
    }

    private function pro(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['pro_until' => now()->addMonth()])->save();

        return $user->fresh();
    }

    public function test_pro_members_get_a_frame_and_others_do_not(): void
    {
        $this->assertSame(User::AVATAR_FRAME_DEFAULT, $this->pro()->avatarFrameColor());
        $this->assertNull(User::factory()->create()->avatarFrameColor());

        $html = view('components.redesign.avatar', ['user' => $this->pro(), 'size' => 40, 'attributes' => new \Illuminate\View\ComponentAttributeBag])->render();
        $this->assertStringContainsString('r6-cerceve', $html);
        $this->assertStringContainsString('--cv:'.User::AVATAR_FRAME_DEFAULT, $html);
    }

    public function test_frame_colour_can_be_changed_in_appearance_settings(): void
    {
        $user = $this->pro();
        $this->actingAs($user)->patch(route('settings.appearance.update'), ['theme' => 'light', 'avatar_frame' => '#d4a63a'])->assertSessionHasNoErrors();
        $this->assertSame('#D4A63A', $user->fresh()->avatarFrameColor());

        $this->actingAs($user)->patch(route('settings.appearance.update'), ['avatar_frame' => 'tema', 'accent' => 'mor']);
        $this->assertSame(config('redesign.accents.mor.light'), $user->fresh()->avatarFrameColor());

        $this->actingAs($user)->patch(route('settings.appearance.update'), ['avatar_frame' => 'kapali']);
        $this->assertNull($user->fresh()->avatarFrameColor());

        $this->actingAs($user)->patch(route('settings.appearance.update'), ['avatar_frame' => 'varsayilan']);
        $this->assertSame(User::AVATAR_FRAME_DEFAULT, $user->fresh()->avatarFrameColor());

        $this->actingAs($user)->patch(route('settings.appearance.update'), ['avatar_frame' => 'url(javascript:1)'])->assertSessionHasErrors('avatar_frame');
        $this->actingAs($user)->get(route('settings.section', 'tasarim'))->assertOk()->assertSee('Profil çerçevesi');
    }

    public function test_non_pro_cannot_set_a_frame(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch(route('settings.appearance.update'), ['avatar_frame' => '#D4A63A'])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->avatar_frame);
    }
}
