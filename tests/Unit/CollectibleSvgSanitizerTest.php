<?php

namespace Tests\Unit;

use App\Support\SvgSanitizer;
use InvalidArgumentException;
use Tests\TestCase;

class CollectibleSvgSanitizerTest extends TestCase
{
    public function test_badge_svg_keeps_artwork_and_removes_active_content(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" onload="alert(1)"><script>alert(1)</script><circle cx="50" cy="50" r="45" fill="#005500"/><image href="https://example.com/a.png"/></svg>';

        $result = (new SvgSanitizer)->sanitize($svg, 5 * 1024 * 1024);

        $this->assertStringContainsString('<circle', $result);
        $this->assertStringNotContainsString('onload', $result);
        $this->assertStringNotContainsString('<script', $result);
        $this->assertStringNotContainsString('https://example.com', $result);
    }

    public function test_badge_svg_can_exceed_the_default_logo_limit(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><!--'.str_repeat('a', 2 * 1024 * 1024).'--><circle r="10"/></svg>';

        $this->assertStringContainsString('<circle', (new SvgSanitizer)->sanitize($svg, 5 * 1024 * 1024));

        $this->expectException(InvalidArgumentException::class);
        (new SvgSanitizer)->sanitize($svg);
    }

    public function test_badge_svg_cannot_exceed_five_megabytes(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new SvgSanitizer)->sanitize(str_repeat('a', 5 * 1024 * 1024 + 1), 5 * 1024 * 1024);
    }
}
