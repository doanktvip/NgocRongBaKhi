<?php

namespace App\Core;

class Paginator
{
    private array $items = [];
    private int $page;
    private int $perPage;
    private int $total;
    private int $totalPages;

    public function __construct($arg1, int $arg2 = 1, ?int $arg3 = null, int $arg4 = 15)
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

    public function getItems(): array
    {
        return $this->items;
    }

    public function setItems(array $items): self
    {
        $this->items = $items;
        return $this;
    }

    public function getCurrentPage(): int { return $this->page; }
    public function getTotalPages(): int  { return $this->totalPages; }
    public function getTotal(): int       { return $this->total; }
    public function offset(): int         { return ($this->page - 1) * $this->perPage; }
    public function limit(): int          { return $this->perPage; }
    public function page(): int           { return $this->page; }
    public function totalPages(): int     { return $this->totalPages; }
    public function total(): int          { return $this->total; }
    public function hasPrev(): bool       { return $this->page > 1; }
    public function hasNext(): bool       { return $this->page < $this->totalPages; }

    public function render(string $baseUrl): string
    {
        if ($this->totalPages <= 1) {
            return '';
        }

        $html = '<nav class="nro-pagination"><ul class="pagination-list">';

        if ($this->hasPrev()) {
            $prevUrl = $this->buildUrl($baseUrl, $this->page - 1);
            $html .= '<li class="page-item"><a href="' . e($prevUrl) . '" class="page-link">&laquo; Trước</a></li>';
        }

        if ($this->totalPages <= 5) {
            $pages = range(1, $this->totalPages);
        } elseif ($this->page <= 3) {
            $pages = [1, 2, 3, 4, '...', $this->totalPages];
        } elseif ($this->page >= $this->totalPages - 2) {
            $pages = [1, '...', $this->totalPages - 3, $this->totalPages - 2, $this->totalPages - 1, $this->totalPages];
        } else {
            $pages = [1, '...', $this->page - 1, $this->page, $this->page + 1, '...', $this->totalPages];
        }

        foreach ($pages as $p) {
            if ($p === '...') {
                $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
                continue;
            }
            $url = $this->buildUrl($baseUrl, (int)$p);
            $active = (int)$p === $this->page ? ' active' : '';
            $html .= '<li class="page-item' . $active . '"><a href="' . e($url) . '" class="page-link">' . $p . '</a></li>';
        }

        if ($this->hasNext()) {
            $nextUrl = $this->buildUrl($baseUrl, $this->page + 1);
            $html .= '<li class="page-item"><a href="' . e($nextUrl) . '" class="page-link">Sau &raquo;</a></li>';
        }

        $html .= '</ul></nav>';
        return $html;
    }

    private function buildUrl(string $baseUrl, int $page): string
    {
        $parts = parse_url($baseUrl);
        $path = $parts['path'] ?? '';
        $query = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }
        $query['page'] = $page;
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