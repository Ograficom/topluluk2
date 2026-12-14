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
        $buz = \App\Support\AvatarFrame::PRESETS['buz'];
        $pro = $this->pro();
        $other = User::factory()->create();

        // Yalnız sahibi görür
        $this->actingAs($pro);
        $this->assertSame([$buz[1], $buz[2]], $pro->avatarFrameColours());
        $html = \Illuminate\Support\Facades\Blade::render('<x-redesign.avatar :user="$user" :size="40" />', ['user' => $pro]);
        $this->assertStringContainsString('data-r6-cerceve', $html);
        $this->assertStringContainsString('--c1:'.$buz[1].';--c2:'.$buz[2], $html);

        $this->actingAs($other);
        $this->assertNull($pro->avatarFrameColours());
        $this->assertStringNotContainsString('data-r6-cerceve', \Illuminate\Support\Facades\Blade::render('<x-redesign.avatar :user="$user" :size="40" />', ['user' => $pro]));
        auth()->logout();
        $this->assertNull($pro->avatarFrameColours());
        $this->assertNull(User::factory()->create()->avatarFrameColours());
    }

    public function test_frame_gradient_can_be_changed_in_appearance_settings(): void
    {
        $user = $this->pro();
        $altin = \App\Support\AvatarFrame::PRESETS['altin'];
        $this->actingAs($user)->patch(route('settings.appearance.update'), ['theme' => 'light', 'avatar_frame' => 'altin'])->assertSessionHasNoErrors();
        $this->assertSame([$altin[1], $altin[2]], $user->fresh()->avatarFrameColours());

        $this->actingAs($user)->patch(route('settings.appearance.update'), ['avatar_frame' => '#112233#aabbcc'])->assertSessionHasNoErrors();
        $this->assertSame(['#112233', '#AABBCC'], $user->fresh()->avatarFrameColours());

        $this->actingAs($user)->patch(route('settings.appearance.update'), ['avatar_frame' => 'tema', 'accent' => 'mor']);
        $mor = config('redesign.accents.mor.light');
        $this->assertSame([$mor, $mor], $user->fresh()->avatarFrameColours());

        $this->actingAs($user)->patch(route('settings.appearance.update'), ['avatar_frame' => 'kapali']);
        $this->assertNull($user->fresh()->avatarFrameColours());

        $this->actingAs($user)->patch(route('settings.appearance.update'), ['avatar_frame' => 'buz']);
        $this->assertNull($user->fresh()->avatar_frame);

        $this->actingAs($user)->patch(route('settings.appearance.update'), ['avatar_frame' => 'yokboyle'])->assertSessionHasErrors('avatar_frame');
        $this->actingAs($user)->patch(route('settings.appearance.update'), ['avatar_frame' => 'url(javascript:1)'])->assertSessionHasErrors('avatar_frame');
        $this->actingAs($user)->get(route('settings.section', 'tasarim'))->assertOk()->assertSee('Profil çerçevesi')->assertSee('Aurora');
    }

    public function test_non_pro_cannot_set_a_frame(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch(route('settings.appearance.update'), ['avatar_frame' => 'altin'])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->avatar_frame);
    }
}
