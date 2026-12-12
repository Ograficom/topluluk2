<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DefaultShareImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_default_share_image_is_served_and_used_in_meta_tags(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('og.png', 1200, 630)->store('seo', 'public');
        $setting = SiteSetting::current() ?? new SiteSetting();
        $setting->id = 1;
        $setting->forceFill(['seo_og_image' => $file])->save();

        $url = $setting->fresh()->shareImageUrl();
        $this->assertStringContainsString('/site-branding/share-image?v=', $url);

        $this->get('/site-branding/share-image')->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->get(route('posts.index'))
            ->assertOk()
            ->assertSee('<meta property="og:image" content="'.e($url).'">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta property="og:image:height" content="630">', false)
            ->assertSee('<meta name="twitter:image" content="'.e($url).'">', false);
    }
}
