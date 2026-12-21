<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\GuideRepository;
use App\Services\GuideService;

class GuideController extends Controller
{
    public function index(): void
    {
        $keyword      = trim((string) Request::query('q', ''));
        $categorySlug = trim((string) Request::query('cat', ''));
        $page         = max(1, (int) Request::query('page', 1));
        $perPage      = 12;

        $categories = GuideRepository::getActiveCategories();
        $result     = GuideRepository::searchGuides($keyword, $categorySlug, $page, $perPage);
        $paginator  = new Paginator($result['total'], $page, $perPage);

        $this->view('guide/index', [
            'title'        => 'Cẩm nang Hướng dẫn',
            'styles'       => ['css/pages/guide.css'],
            'scripts'      => ['js/pages/guide.js'],
            'categories'   => $categories,
            'guides'       => $result['items'],
            'keyword'      => $keyword,
            'categorySlug' => $categorySlug,
            'paginator'    => $paginator,
        ]);
    }

    public function search(): void
    {
        $keyword      = trim((string) Request::query('q', ''));
        $categorySlug = trim((string) Request::query('cat', ''));
        $result       = GuideRepository::searchGuides($keyword, $categorySlug, 1, 8);

        $items = [];
        foreach ($result['items'] as $row) {
            $items[] = [
                'slug'     => (string) $row['slug'],
                'title'    => (string) $row['title'],
                'summary'  => (string) $row['summary'],
                'category' => (string) $row['category_name'],
                'url'      => url('/guide/' . rawurlencode((string) $row['slug'])),
            ];
        }

        $this->json([
            'ok'    => true,
            'total' => $result['total'],
            'items' => $items,
        ]);
    }

    public function show(string $slug): void
    {
        $guide = GuideRepository::findBySlug(trim($slug));
        if ($guide === null) {
            Response::abort(404, 'Không tìm thấy bài hướng dẫn này.');
            return;
        }

        GuideRepository::incrementViews((int) $guide['id']);

        $meta = json_decode((string) ($guide['meta_json'] ?? 'null'), true);
        $meta = is_array($meta) ? $meta : [];

        $rawSections = json_decode((string) ($guide['sections_json'] ?? '[]'), true);
        $rawSections = is_array($rawSections) ? $rawSections : [];
        $sections    = GuideService::hydrateSections($rawSections);

        $related = GuideRepository::getRelatedGuides((int) $guide['category_id'], (int) $guide['id'], 4);

        $this->view('guide/show', [
            'title'       => (string) $guide['title'] . ' — Cẩm nang',
            'description' => (string) ($guide['summary'] ?? ''),
            'styles'      => ['css/pages/guide.css'],
            'scripts'     => ['js/pages/guide.js'],
            'guide'       => $guide,
            'meta'        => $meta,
            'sections'    => $sections,
            'related'     => $related,
        ]);
    }
}
