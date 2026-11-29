<?php

namespace App\Core;

class Paginator
{
    private array $items = [];
    private int $page;
    private int $perPage;
    private int $total;
    private int $totalPages;

    public function __construct($arg1, $arg2 = 1, $arg3 = 1, $arg4 = 15)
    {
        if (is_array($arg1)) {
            // Dạng: new Paginator($items, $total, $page, $perPage)
            $this->items      = $arg1;
            $this->total      = max(0, (int)$arg2);
            $this->page       = max(1, (int)$arg3);
            $this->perPage    = max(1, (int)$arg4);
        } else {
            // Dạng: new Paginator($total, $page, $perPage)
            $this->total      = max(0, (int)$arg1);
            $this->page       = max(1, (int)$arg2);
            $this->perPage    = max(1, (int)$arg3);
        }

        $this->totalPages = (int)ceil($this->total / $this->perPage);
        $this->totalPages = max(1, $this->totalPages);
        $this->page       = min(max(1, $this->page), $this->totalPages);
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function setItems(array $items): self
    {
        $this->items = $items;
        return $this;
    }

    public function getCurrentPage(): int
    {
        return $this->page;
    }

    public function getTotalPages(): int
    {
        return $this->totalPages;
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function limit(): int
    {
        return $this->perPage;
    }

    public function page(): int
    {
        return $this->page;
    }

    public function totalPages(): int
    {
        return $this->totalPages;
    }

    public function total(): int
    {
        return $this->total;
    }

    public function hasPrev(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->totalPages;
    }

    public function render(string $baseUrl): string
    {
        if ($this->totalPages <= 1) {
            return '';
        }

        $separator = str_contains($baseUrl, '?') ? '&' : '?';
        $html = '<nav class="nro-pagination"><ul class="pagination-list">';

        if ($this->hasPrev()) {
            $prevUrl = $baseUrl . $separator . 'page=' . ($this->page - 1);
            $html .= '<li class="page-item"><a href="' . e($prevUrl) . '" class="page-link">&laquo; Trước</a></li>';
        }

        for ($i = max(1, $this->page - 2); $i <= min($this->totalPages, $this->page + 2); $i++) {
            $url = $baseUrl . $separator . 'page=' . $i;
            $active = $i === $this->page ? ' active' : '';
            $html .= '<li class="page-item' . $active . '"><a href="' . e($url) . '" class="page-link">' . $i . '</a></li>';
        }

        if ($this->hasNext()) {
            $nextUrl = $baseUrl . $separator . 'page=' . ($this->page + 1);
            $html .= '<li class="page-item"><a href="' . e($nextUrl) . '" class="page-link">Sau &raquo;</a></li>';
        }

        $html .= '</ul></nav>';
        return $html;
    }
}
