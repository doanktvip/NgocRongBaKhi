<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\FileCache;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\GuideRepository;
use App\Services\GuideService;

class GuideController extends Controller
{
    public function index(): void
    {
        Session::releaseLockIfReadOnly();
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
        Session::releaseLockIfReadOnly();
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
        Session::releaseLockIfReadOnly();
        $cleanSlug = trim($slug);
        $guide = GuideRepository::findBySlug($cleanSlug);
        if ($guide === null) {
            Response::abort(404, 'Không tìm thấy bài hướng dẫn này.');
            return;
        }

        $rawSections = json_decode((string) ($guide['sections_json'] ?? '[]'), true);
        $rawSections = is_array($rawSections) ? $rawSections : [];
        $cacheKey = 'guide_hydrated_' . sha1($cleanSlug . '|' . GuideRepository::contentVersion() . '|' . (string) ($guide['updated_at'] ?? ''));
        $cachedSections = (new FileCache())->remember(
            $cacheKey,
            600,
            static fn (): array => GuideService::hydrateSections($rawSections)
        );
        $sections = is_array($cachedSections) ? $cachedSections : [];

        $this->view('guide/show', [
            'title'       => (string) $guide['title'] . ' — Cẩm nang',
            'description' => (string) ($guide['summary'] ?? ''),
            'styles'      => ['css/pages/guide.css'],
            'scripts'     => ['js/pages/guide.js'],
            'guide'       => $guide,
            'sections'    => $sections,
        ]);
    }
}
