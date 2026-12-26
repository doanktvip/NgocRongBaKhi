<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

final class HtmlSanitizerTest extends TestCase
{
    public function testRemovesScriptAndEventHandlersAndJavascriptUrls(): void
    {
        $dirty = '<p>Hello <script>alert(1)</script><img src="x" onerror="alert(2)">'
            . '<a href="javascript:alert(3)" onclick="evil()">Click</a></p>';

        $clean = HtmlSanitizer::clean($dirty);

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('alert(1)', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringContainsString('Hello', $clean);
        $this->assertStringContainsString('Click', $clean);
    }

    public function testKeepsSafeTagsAndAttributes(): void
    {
        $input = '<p>Xin chào <strong>chiến binh</strong> '
            . '<a href="https://example.com/guide">Xem hướng dẫn</a> '
            . '<img src="/uploads/demo.png" alt="Demo"></p>';

        $clean = HtmlSanitizer::clean($input);

        $this->assertStringContainsString('<strong>chiến binh</strong>', $clean);
        $this->assertStringContainsString('href="https://example.com/guide"', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer nofollow"', $clean);
        $this->assertStringContainsString('src="/uploads/demo.png"', $clean);
        $this->assertStringContainsString('alt="Demo"', $clean);
    }

    public function testDropsDisallowedEmbedTagsAndUnwrapsCustomTags(): void
    {
        $input = '<div><span>Nội dung</span><iframe src="https://evil.test"></iframe><svg><path></path></svg></div>';
        $clean = HtmlSanitizer::clean($input);

        $this->assertStringContainsString('<span>Nội dung</span>', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringNotContainsString('<svg', $clean);
        $this->assertStringNotContainsString('<div', $clean);
    }
}
