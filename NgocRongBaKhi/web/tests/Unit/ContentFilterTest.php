<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ContentFilter;
use PHPUnit\Framework\TestCase;

final class ContentFilterTest extends TestCase
{
    public function testDetectsProfanityAndObfuscatedWords(): void
    {
        $this->assertTrue(ContentFilter::containsProfanity('Đây là nội dung chứa vcl không hợp lệ'));
        $this->assertTrue(ContentFilter::containsProfanity('Quảng cáo tài xỉu uy tín'));
        $this->assertTrue(ContentFilter::containsProfanity('Chèn ký tự d.m để lách'));
    }

    public function testAllowsCleanTextAndEmptyInput(): void
    {
        $this->assertFalse(ContentFilter::containsProfanity(''));
        $this->assertFalse(ContentFilter::containsProfanity('   '));
        $this->assertFalse(ContentFilter::containsProfanity('Chào mừng anh em đến với Ngọc Rồng Bá Khí'));
    }
}
