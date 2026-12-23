<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\InlineIconSheet;
use PHPUnit\Framework\TestCase;

final class InlineIconSheetTest extends TestCase
{
    private string $tempIconDir;
    private string|false $origDataDir;
    private string|false $origIconPath;

    protected function setUp(): void
    {
        InlineIconSheet::reset();
        $this->origDataDir = getenv('GAME_DATA_DIR');
        $this->origIconPath = getenv('GAME_ICON_PATH');

        $this->tempIconDir = sys_get_temp_dir() . '/wbk_icon_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempIconDir . '/x2', 0777, true);

        // 1x1 transparent PNG hợp lệ
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true);
        if (is_string($png)) {
            file_put_contents($this->tempIconDir . '/x2/777.png', $png);
        }

        putenv('GAME_DATA_DIR=');
        $_ENV['GAME_DATA_DIR'] = '';
        $_SERVER['GAME_DATA_DIR'] = '';
        putenv('GAME_ICON_PATH=' . $this->tempIconDir);
        $_ENV['GAME_ICON_PATH'] = $this->tempIconDir;
        $_SERVER['GAME_ICON_PATH'] = $this->tempIconDir;
    }

    protected function tearDown(): void
    {
        InlineIconSheet::reset();

        if ($this->origDataDir === false) {
            putenv('GAME_DATA_DIR');
            unset($_ENV['GAME_DATA_DIR'], $_SERVER['GAME_DATA_DIR']);
        } else {
            putenv('GAME_DATA_DIR=' . $this->origDataDir);
            $_ENV['GAME_DATA_DIR'] = $this->origDataDir;
            $_SERVER['GAME_DATA_DIR'] = $this->origDataDir;
        }

        if ($this->origIconPath === false) {
            putenv('GAME_ICON_PATH');
            unset($_ENV['GAME_ICON_PATH'], $_SERVER['GAME_ICON_PATH']);
        } else {
            putenv('GAME_ICON_PATH=' . $this->origIconPath);
            $_ENV['GAME_ICON_PATH'] = $this->origIconPath;
            $_SERVER['GAME_ICON_PATH'] = $this->origIconPath;
        }

        @unlink($this->tempIconDir . '/x2/777.png');
        @rmdir($this->tempIconDir . '/x2');
        @rmdir($this->tempIconDir);
    }

    public function testNegativeOrMissingIconReturnsNullAndEmptyHtml(): void
    {
        $this->assertNull(InlineIconSheet::resolveClass(-1));
        $this->assertSame('', InlineIconSheet::render(-5, 'Invalid'));
        $this->assertNull(InlineIconSheet::resolveClass(99999999));
        $this->assertSame('', InlineIconSheet::renderStyleTag());
    }

    public function testDeduplicatesRegisteredIconsAndHidesRealIconId(): void
    {
        $cls1 = InlineIconSheet::resolveClass(777);
        $cls2 = InlineIconSheet::resolveClass(777);

        $this->assertNotNull($cls1);
        $this->assertSame($cls1, $cls2);
        $this->assertMatchesRegularExpression('/^gi-[a-f0-9]{10}$/', (string) $cls1);
        $this->assertStringNotContainsString('777', (string) $cls1);

        $html = InlineIconSheet::render(777, 'Vật phẩm test', 22, 'custom-icon', 'x2', true, 'Tooltip');
        $this->assertStringContainsString('class="gi-sprite ' . $cls1 . ' gi-sprite--pixel custom-icon"', $html);
        $this->assertStringContainsString('aria-label="Vật phẩm test"', $html);
        $this->assertStringContainsString('title="Tooltip"', $html);
        $this->assertStringContainsString('width:22px;height:22px;', $html);

        $style = InlineIconSheet::renderStyleTag();
        $this->assertStringStartsWith('<style>', $style);
        $this->assertStringEndsWith('</style>', $style);
        $this->assertStringContainsString('.' . $cls1 . '{background-image:url(data:image/png;base64,', $style);
        $this->assertSame(1, substr_count($style, '.' . $cls1 . '{'));

        // Sau renderStyleTag() trạng thái đã reset về rỗng
        $this->assertSame('', InlineIconSheet::renderStyleTag());
    }
}
