<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Repositories\Admin\AdminGuideRepository;
use App\Repositories\Admin\AdminRecipeRepository;
use App\Services\GuideService;

class AdminGuideController extends Controller
{
    public function index(): void
    {
        $this->view('admin/guides/index', [
            'title'      => 'Quản lý Cẩm nang Hướng dẫn',
            'categories' => AdminGuideRepository::allCategories(),
            'guides'     => AdminGuideRepository::allGuides(),
        ], 'layouts/admin');
    }

    public function create(): void
    {
        $this->view('admin/guides/form', [
            'title'      => 'Thêm bài hướng dẫn mới',
            'scripts'    => ['js/pages/admin-guides.js'],
            'isCreate'   => true,
            'guide'      => [
                'id'             => 0,
                'category_id'    => 0,
                'slug'           => '',
                'title'          => '',
                'summary'        => '',
                'keywords'       => '',
                'meta_json'      => '{}',
                'sections_json'  => '[]',
                'schema_version' => 1,
                'is_pinned'      => 0,
                'status'         => 'draft',
                'sort_order'     => 0,
            ],
            'categories' => AdminGuideRepository::allCategories(),
            'recipes'    => AdminRecipeRepository::all(),
        ], 'layouts/admin');
    }

    public function store(): void
    {
        $parsed = $this->readGuidePayload(0);
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect('/admin/guides/create');
            return;
        }

        $id = AdminGuideRepository::createGuide($parsed['data']);
        Logger::info('Admin tạo bài hướng dẫn', ['id' => $id, 'slug' => $parsed['data']['slug'], 'admin' => auth()['username'] ?? '']);
        Flash::success('Đã tạo bài hướng dẫn "' . $parsed['data']['title'] . '".');
        $this->redirect('/admin/guides/' . $id . '/edit');
    }

    public function edit(string $id): void
    {
        $guideId = ctype_digit($id) ? (int) $id : 0;
        $guide = $guideId > 0 ? AdminGuideRepository::findGuide($guideId) : null;
        if ($guide === null) {
            Flash::error('Không tìm thấy bài hướng dẫn.');
            $this->redirect('/admin/guides');
            return;
        }

        $this->view('admin/guides/form', [
            'title'      => 'Sửa hướng dẫn: ' . (string) $guide['title'],
            'scripts'    => ['js/pages/admin-guides.js'],
            'isCreate'   => false,
            'guide'      => $guide,
            'categories' => AdminGuideRepository::allCategories(),
            'recipes'    => AdminRecipeRepository::all(),
        ], 'layouts/admin');
    }

    public function update(string $id): void
    {
        $guideId = ctype_digit($id) ? (int) $id : 0;
        if ($guideId <= 0 || AdminGuideRepository::findGuide($guideId) === null) {
            Flash::error('Không tìm thấy bài hướng dẫn.');
            $this->redirect('/admin/guides');
            return;
        }

        $parsed = $this->readGuidePayload($guideId);
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect('/admin/guides/' . $guideId . '/edit');
            return;
        }

        AdminGuideRepository::updateGuide($guideId, $parsed['data']);
        Logger::info('Admin cập nhật bài hướng dẫn', ['id' => $guideId, 'slug' => $parsed['data']['slug'], 'admin' => auth()['username'] ?? '']);
        Flash::success('Đã lưu bài hướng dẫn "' . $parsed['data']['title'] . '".');
        $this->redirect('/admin/guides/' . $guideId . '/edit');
    }

    public function toggle(string $id): void
    {
        $guideId = ctype_digit($id) ? (int) $id : 0;
        $next = $guideId > 0 ? AdminGuideRepository::toggleGuideStatus($guideId) : null;
        if ($next === null) {
            Flash::error('Không tìm thấy bài hướng dẫn.');
        } else {
            Flash::success($next === 'published' ? 'Đã xuất bản bài hướng dẫn.' : 'Đã chuyển về bản nháp.');
        }
        $this->redirect('/admin/guides');
    }

    public function clone(string $id): void
    {
        $guideId = ctype_digit($id) ? (int) $id : 0;
        $adminId = isset(auth()['id']) ? (int) auth()['id'] : null;
        $newId = $guideId > 0 ? AdminGuideRepository::cloneGuide($guideId, $adminId) : null;
        if ($newId === null) {
            Flash::error('Không tìm thấy bài hướng dẫn để nhân bản.');
            $this->redirect('/admin/guides');
            return;
        }
        Flash::success("Đã nhân bản sang bài mới #{$newId} (trạng thái Bản nháp).");
        $this->redirect('/admin/guides/' . $newId . '/edit');
    }

    public function delete(string $id): void
    {
        $guideId = ctype_digit($id) ? (int) $id : 0;
        if ($guideId <= 0 || !AdminGuideRepository::deleteGuide($guideId)) {
            Flash::error('Không tìm thấy bài hướng dẫn để xóa.');
        } else {
            Logger::warning('Admin xóa bài hướng dẫn', ['id' => $guideId, 'admin' => auth()['username'] ?? '']);
            Flash::success("Đã xóa bài hướng dẫn #{$guideId}.");
        }
        $this->redirect('/admin/guides');
    }

    public function storeCategory(): void
    {
        $name      = trim((string) Request::post('name', ''));
        $slugRaw   = trim((string) Request::post('slug', ''));
        $slug      = $slugRaw !== '' ? GuideService::slugify($slugRaw) : GuideService::slugify($name);
        $parentRaw = trim((string) Request::post('parent_id', ''));
        $parentId  = ($parentRaw !== '' && ctype_digit($parentRaw) && (int) $parentRaw > 0) ? (int) $parentRaw : null;
        $desc      = trim((string) Request::post('description', ''));
        $icon      = trim((string) Request::post('icon', ''));
        $sortOrder = (int) Request::post('sort_order', 0);
        $isActive  = (int) Request::post('is_active', 1) === 1 ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            Flash::error('Tên danh mục phải dài từ 1 đến 100 ký tự.');
            $this->redirect('/admin/guides');
            return;
        }

        AdminGuideRepository::createCategory([
            'parent_id'   => $parentId,
            'slug'        => $slug,
            'name'        => $name,
            'description' => $desc !== '' ? mb_substr($desc, 0, 200) : null,
            'icon'        => mb_substr($icon, 0, 30),
            'sort_order'  => $sortOrder,
            'is_active'   => $isActive,
        ]);
        Flash::success("Đã tạo danh mục \"{$name}\".");
        $this->redirect('/admin/guides');
    }

    public function updateCategory(string $id): void
    {
        $catId = ctype_digit($id) ? (int) $id : 0;
        if ($catId <= 0 || AdminGuideRepository::findCategory($catId) === null) {
            Flash::error('Không tìm thấy danh mục.');
            $this->redirect('/admin/guides');
            return;
        }

        $name      = trim((string) Request::post('name', ''));
        $slugRaw   = trim((string) Request::post('slug', ''));
        $slug      = $slugRaw !== '' ? GuideService::slugify($slugRaw) : GuideService::slugify($name);
        $parentRaw = trim((string) Request::post('parent_id', ''));
        $parentId  = ($parentRaw !== '' && ctype_digit($parentRaw) && (int) $parentRaw > 0 && (int) $parentRaw !== $catId)
            ? (int) $parentRaw
            : null;
        $desc      = trim((string) Request::post('description', ''));
        $icon      = trim((string) Request::post('icon', ''));
        $sortOrder = (int) Request::post('sort_order', 0);
        $isActive  = (int) Request::post('is_active', 1) === 1 ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            Flash::error('Tên danh mục không hợp lệ.');
            $this->redirect('/admin/guides');
            return;
        }

        AdminGuideRepository::updateCategory($catId, [
            'parent_id'   => $parentId,
            'slug'        => $slug,
            'name'        => $name,
            'description' => $desc !== '' ? mb_substr($desc, 0, 200) : null,
            'icon'        => mb_substr($icon, 0, 30),
            'sort_order'  => $sortOrder,
            'is_active'   => $isActive,
        ]);
        Flash::success("Đã cập nhật danh mục \"{$name}\".");
        $this->redirect('/admin/guides');
    }

    public function deleteCategory(string $id): void
    {
        $catId = ctype_digit($id) ? (int) $id : 0;
        if ($catId <= 0 || !AdminGuideRepository::deleteCategory($catId)) {
            Flash::error('Không thể xóa danh mục (không tồn tại, còn bài viết hoặc còn danh mục con).');
        } else {
            Flash::success("Đã xóa danh mục #{$catId}.");
        }
        $this->redirect('/admin/guides');
    }

    /**
     * @return array{data?: array<string, mixed>, error?: string}
     */
    private function readGuidePayload(int $excludeId): array
    {
        $categoryId = (int) Request::post('category_id', 0);
        $title      = trim((string) Request::post('title', ''));
        $slugRaw    = trim((string) Request::post('slug', ''));
        $slug       = $slugRaw !== '' ? GuideService::slugify($slugRaw) : GuideService::slugify($title);
        $summary    = trim((string) Request::post('summary', ''));
        $keywords   = trim((string) Request::post('keywords', ''));
        $isPinned   = (int) Request::post('is_pinned', 0) === 1 ? 1 : 0;
        $status     = trim((string) Request::post('status', 'published'));
        if (!in_array($status, AdminGuideRepository::STATUSES, true)) {
            $status = 'draft';
        }
        $sortOrder  = (int) Request::post('sort_order', 0);

        if ($categoryId <= 0) {
            return ['error' => 'Vui lòng chọn danh mục.'];
        }
        if ($title === '' || mb_strlen($title, 'UTF-8') > 180) {
            return ['error' => 'Tiêu đề phải dài từ 1 đến 180 ký tự.'];
        }
        if (AdminGuideRepository::slugExists($slug, $excludeId)) {
            return ['error' => "Slug \"{$slug}\" đã tồn tại, vui lòng đổi slug khác."];
        }

        $meta = array_filter([
            'npc'         => trim((string) Request::post('meta_npc', '')),
            'map'         => trim((string) Request::post('meta_map', '')),
            'requirement' => trim((string) Request::post('meta_requirement', '')),
        ], static fn (string $v): bool => $v !== '');

        $rawSections = json_decode((string) Request::post('sections_json', '[]'), true);
        if (!is_array($rawSections)) {
            return ['error' => 'sections_json không đúng định dạng mảng JSON.'];
        }
        $cleanSections = GuideService::sanitizeSections($rawSections);
        $searchText = GuideService::toAsciiSearch($title . ' ' . $summary . ' ' . $keywords);

        return [
            'data' => [
                'category_id'    => $categoryId,
                'slug'           => $slug,
                'title'          => $title,
                'summary'        => mb_substr($summary, 0, 300),
                'keywords'       => $keywords,
                'search_text'    => $searchText,
                'meta_json'      => (string) json_encode($meta, JSON_UNESCAPED_UNICODE),
                'sections_json'  => (string) json_encode($cleanSections, JSON_UNESCAPED_UNICODE),
                'schema_version' => 1,
                'is_pinned'      => $isPinned,
                'status'         => $status,
                'sort_order'     => $sortOrder,
                'updated_by'     => isset(auth()['id']) ? (int) auth()['id'] : null,
            ],
        ];
    }
}
