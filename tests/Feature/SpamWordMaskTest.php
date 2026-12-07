<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use App\Services\CommentSpamFilter;
use App\Support\SpamWordMask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpamWordMaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_word_masks_preserve_other_text_and_do_not_flag_comments(): void
    {
        $settings = SiteSetting::current() ?? new SiteSetting;
        $settings->id = 1;
        $settings->fill([
            'post_spam_enabled' => true, 'post_spam_words' => ['yasak'],
            'comment_spam_enabled' => true, 'comment_spam_words' => ['kötü'],
            'comment_spam_max_links' => 1, 'comment_spam_rate_limit' => 4,
        ])->save();

        $html = SpamWordMask::render('Merhaba YASAK dünya & <script>');
        $this->assertStringContainsString('content-spam-mask', $html);
        $this->assertStringContainsString('data-spam-particles data-speed="1" data-density="70"', $html);
        $this->assertStringContainsString('data-spam-particles', SpamWordMask::render('yasak kötü', 'note'));
        $this->assertStringContainsString('Merhaba ', $html);
        $this->assertStringContainsString(' dünya &amp; &lt;script&gt;', $html);
        $this->assertStringNotContainsString('YASAK', $html);
        $this->assertSame('yasaklı', SpamWordMask::render('yasaklı'));
        $this->assertSame('yasak', SpamWordMask::render('yasak', 'comment'));
        $this->assertStringContainsString('content-spam-mask', SpamWordMask::comment('Bu KÖTÜ bir söz'));
        $this->assertStringContainsString('<b>', SpamWordMask::editor('<b>yasak</b> güzel'));
        $this->assertStringNotContainsString('yasak', SpamWordMask::editor('<b>yasak</b> güzel'));

        $user = User::factory()->create();
        $filter = app(CommentSpamFilter::class);
        $this->assertFalse($filter->shouldFlag($user->id, 'Bu kötü bir söz'));
        $this->assertTrue($filter->shouldFlag($user->id, 'https://a.example https://b.example'));
    }
}
