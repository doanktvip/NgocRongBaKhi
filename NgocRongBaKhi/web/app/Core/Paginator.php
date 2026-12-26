<?php

declare(strict_types=1);

namespace App\Core;

class Paginator
{
    /** @var array<int, mixed> */
    private array $items = [];
    private int $page;
    private int $perPage;
    private int $total;
    private int $totalPages;

    /**
     * @param array<int, mixed>|int $arg1
     */
    public function __construct(array|int $arg1, int $arg2 = 1, ?int $arg3 = null, int $arg4 = 15)
    {
        if (is_array($arg1)) {
            // Dạng 1: new Paginator($items, $total, $page, $perPage)
            $this->items   = $arg1;
            $this->total   = max(0, $arg2);
            $this->page    = max(1, $arg3 ?? 1);
            $this->perPage = max(1, $arg4);
        } else {
            // Dạng 2: new Paginator($total, $page, $perPage)
            $this->total   = max(0, (int)$arg1);
            $this->page    = max(1, $arg2);
            $this->perPage = max(1, $arg3 ?? 15);
        }

        $this->totalPages = max(1, (int)ceil($this->total / $this->perPage));
        $this->page       = min(max(1, $this->page), $this->totalPages);
    }

    /** @return array<int, mixed> */
    public function getItems(): array
    {
        return $this->items;
    }

    /** @param array<int, mixed> $items */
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

    public function render(string $baseUrl, string $pageParam = 'page'): string
    {
        if ($this->totalPages <= 1) {
            return '';
        }

        $pages = [1];
        $start = max(2, $this->page - 1);
        $end   = min($this->totalPages - 1, $this->page + 1);

        if ($this->page <= 3) {
            $end = min($this->totalPages - 1, 4);
        } elseif ($this->page >= $this->totalPages - 2) {
            $start = max(2, $this->totalPages - 3);
        }

        if ($start > 2) {
            $pages[] = $start === 3 ? 2 : '...';
        }

        for ($i = $start; $i <= $end; $i++) {
            $pages[] = $i;
        }

        if ($end < $this->totalPages - 1) {
            $pages[] = $end === $this->totalPages - 2 ? $this->totalPages - 1 : '...';
        }

        $pages[] = $this->totalPages;

        $html = '<nav class="nro-pagination" aria-label="Phân trang"><ul class="pagination-list">';

        foreach ($pages as $p) {
            if ($p === '...') {
                $html .= '<li class="page-item disabled" aria-hidden="true"><span class="page-link">...</span></li>';
                continue;
            }

            $pageNum = (int) $p;
            if ($pageNum === $this->page) {
                $html .= '<li class="page-item active"><span class="page-link" aria-current="page">' . $pageNum . '</span></li>';
                continue;
            }

            $url = $this->buildUrl($baseUrl, $pageNum, $pageParam);
            $html .= '<li class="page-item"><a href="' . e($url) . '" class="page-link">' . $pageNum . '</a></li>';
        }

        $html .= '</ul></nav>';
        return $html;
    }

    private function buildUrl(string $baseUrl, int $page, string $pageParam = 'page'): string
    {
        $parts = parse_url($baseUrl);
        $path = $parts['path'] ?? '';
        $query = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }
        $query[$pageParam] = $page;
        $queryString = http_build_query($query);

        $url = '';
        if (isset($parts['scheme'])) {
            $url .= $parts['scheme'] . '://';
        }
        if (isset($parts['host'])) {
            $url .= $parts['host'];
            if (isset($parts['port'])) {
                $url .= ':' . $parts['port'];
            }
        }
        $url .= $path;
        if (!empty($queryString)) {
            $url .= '?' . $queryString;
        }
        if (isset($parts['fragment'])) {
            $url .= '#' . $parts['fragment'];
        }
        return $url;
    }
}
