<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Paginator;
use PHPUnit\Framework\TestCase;

final class PaginatorTest extends TestCase
{
    public function testHandlesZeroItems(): void
    {
        $paginator = new Paginator(0, 1, 15);

        $this->assertSame(0, $paginator->getTotal());
        $this->assertSame(1, $paginator->getTotalPages());
        $this->assertSame(1, $paginator->getCurrentPage());
        $this->assertSame(0, $paginator->offset());
        $this->assertFalse($paginator->hasPrev());
        $this->assertFalse($paginator->hasNext());
        $this->assertSame('', $paginator->render('/items'));
    }

    public function testClampsNegativeAndOverflowPages(): void
    {
        $low = new Paginator(45, -5, 10);
        $this->assertSame(5, $low->totalPages());
        $this->assertSame(1, $low->page());
        $this->assertSame(0, $low->offset());
        $this->assertFalse($low->hasPrev());
        $this->assertTrue($low->hasNext());

        $high = new Paginator(45, 99, 10);
        $this->assertSame(5, $high->page());
        $this->assertSame(40, $high->offset());
        $this->assertTrue($high->hasPrev());
        $this->assertFalse($high->hasNext());
    }

    public function testConstructsWithItemsArrayAndRendersPaginationHtml(): void
    {
        $items = [['id' => 1], ['id' => 2]];
        $paginator = new Paginator($items, 100, 5, 10);

        $this->assertSame($items, $paginator->getItems());
        $this->assertSame(40, $paginator->offset());
        $this->assertSame(10, $paginator->limit());

        $html = $paginator->render('/admin/items?q=abc');
        $this->assertStringContainsString('aria-current="page">5<', $html);
        $this->assertStringContainsString('q=abc&amp;page=6', $html);
    }
}
