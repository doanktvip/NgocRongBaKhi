<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Session;
use App\Middlewares\RateLimitMiddleware;
use App\Repositories\PostRepository;
use App\Services\AuthService;
use App\Services\ContentFilter;
use App\Services\ForumImageService;
use App\Services\HtmlSanitizer;

class ForumController extends Controller
{
    public function index(): void
    {
        Session::releaseLockIfReadOnly();
        $page = max(1, (int) (Request::query('page', 1)));
        $perPage = max(1, (int) Config::get('forum.per_page', 10));

        $rawCat = Request::query('cat', '');
        $category = ($rawCat !== '' && ctype_digit((string) $rawCat)) ? (int) $rawCat : null;
        if ($category !== null && !array_key_exists($category, PostRepository::CATEGORIES)) {
            $category = null;
        }

        $keyword = trim((string) (Request::query('q', '')));
        if ($keyword !== '') {
            $searchLimiter = RateLimitMiddleware::forumSearch();
            if (!$searchLimiter()) {
                return;
            }
        }
        $sort = (string) (Request::query('sort', 'latest'));
        if (!in_array($sort, ['latest', 'popular', 'most_commented'], true)) {
            $sort = 'latest';
        }

        $result = PostRepository::paginatePublished($page, $perPage, $category, $keyword, $sort);
        $paginator = new Paginator($result['total'], $page, $perPage);

        $queryParams = [];
        if ($category !== null) {
            $queryParams['cat'] = $category;
        }
        if ($keyword !== '') {
            $queryParams['q'] = $keyword;
        }
        if ($sort !== 'latest') {
            $queryParams['sort'] = $sort;
        }
        $baseUrl = '/forum' . ($queryParams !== [] ? '?' . http_build_query($queryParams) : '');

        $user = auth();

        $this->view('forum/index', [
            'title' => 'Diễn đàn',
            'posts' => $result['items'],
            'paginator' => $paginator,
            'baseUrl' => $baseUrl,
            'categories' => PostRepository::CATEGORIES,
            'activeCategory' => $category,
            'keyword' => $keyword,
            'sort' => $sort,
            'user' => $user,
            'canPost' => $this->canParticipate($user),
            'styles' => ['css/pages/forum.css'],
        ]);
    }

    public function show(string $id): void
    {
        $postId = ctype_digit($id) ? (int) $id : 0;
        if ($postId <= 0) {
            $this->redirect('/forum');
            return;
        }

        $post = PostRepository::findPublishedById($postId);
        if ($post === null) {
            Flash::error('Bài viết không tồn tại hoặc đã bị ẩn.');
            $this->redirect('/forum');
            return;
        }

        Session::releaseLockIfReadOnly();
        $user = auth();
        $hasLiked = $user !== null && PostRepository::hasLiked($postId, (int) $user['id']);

        $commentsPerPage = max(1, (int) Config::get('forum.comments_per_page', 10));
        $commentData = PostRepository::paginateRootComments($postId, $commentsPerPage, 0);
        $totalComments = PostRepository::countComments($postId);

        $this->view('forum/show', [
            'title' => $post['tieude'] . ' - Diễn đàn',
            'post' => $post,
            'rootComments' => $commentData['roots'],
            'repliesByParent' => $commentData['repliesByParent'],
            'hasMoreComments' => $commentData['hasMore'],
            'commentsPerPage' => $commentsPerPage,
            'totalComments' => $totalComments,
            'hasLiked' => $hasLiked,
            'user' => $user,
            'canComment' => $this->canParticipate($user),
            'isAdmin' => $user !== null && (int) ($user['is_admin'] ?? 0) === 1,
            'isOwner' => $user !== null && (int) $user['id'] === (int) $post['account_id'],
            'styles' => ['css/pages/forum.css'],
            'scripts' => ['js/pages/forum-show.js'],
        ]);
    }

    public function comments(string $id): void
    {
        $postId = ctype_digit($id) ? (int) $id : 0;
        if ($postId <= 0 || PostRepository::findPublishedById($postId) === null) {
            $this->json(['error' => 'Bài viết không tồn tại.'], 404);
            return;
        }

        $offset = max(0, (int) (Request::query('offset', 0)));
        $limit = max(1, (int) Config::get('forum.comments_per_page', 10));
        $commentData = PostRepository::paginateRootComments($postId, $limit, $offset);

        $user = auth();
        $canComment = $this->canParticipate($user);
        $isAdmin = $user !== null && (int) ($user['is_admin'] ?? 0) === 1;
        $adminPinVerified = $isAdmin && AuthService::isAdminPinVerified();
        $repliesByParent = $commentData['repliesByParent'];

        ob_start();
        foreach ($commentData['roots'] as $comment) {
            $this->view('forum/_comment_item', [
                'post' => ['id' => $postId],
                'comment' => $comment,
                'replies' => $repliesByParent[(int) $comment['id']] ?? [],
                'user' => $user,
                'canComment' => $canComment,
                'isAdmin' => $isAdmin,
            'adminPinVerified' => $adminPinVerified,
            ], null);
        }
        $html = (string) ob_get_clean();

        $this->json([
            'html' => $html,
            'has_more' => $commentData['hasMore'],
            'next_offset' => $offset + count($commentData['roots']),
        ]);
    }

    public function create(): void
    {
        $user = auth();
        if (!$this->canParticipate($user)) {
            Flash::error('Tài khoản cần mở thành viên (Active) mới có thể đăng bài.');
            $this->redirect('/forum');
            return;
        }

        $isAdmin = (int) ($user['is_admin'] ?? 0) === 1;
        $adminPinVerified = true;
        if ($isAdmin) {
            $acc = \App\Repositories\AccountRepository::findById((int) $user['id']);
            if (!$acc || empty($acc['pin'])) {
                Flash::error('Tài khoản Admin cần cài đặt mã PIN trước khi tạo bài viết.');
                $this->redirect('/account#security');
                return;
            }
            $adminPinVerified = AuthService::isAdminPinVerified();
        }
        $dailyLimit = max(1, (int) Config::get('forum.daily_post_limit', 1));
        if (!$isAdmin && PostRepository::countTodayByAccount((int) $user['id']) >= $dailyLimit) {
            Flash::error("Mỗi ngày bạn chỉ được đăng tối đa {$dailyLimit} bài viết.");
            $this->redirect('/forum');
            return;
        }

        $this->view('forum/create', [
            'title' => 'Tạo bài viết mới - Diễn đàn',
            'categories' => PostRepository::CATEGORIES,
            'user' => $user,
            'isAdmin' => $isAdmin,
            'adminPinVerified' => $adminPinVerified,
            'contentMin' => (int) Config::get('forum.content_min', 10),
            'contentMax' => (int) Config::get('forum.content_max', 5000),
            'styles' => [
                'css/pages/forum.css',
            ],
            'scripts' => $isAdmin ? ['js/pages/forum-editor.js'] : [],
        ]);
    }

    public function store(): void
    {
        $user = auth();
        if (!$this->canParticipate($user)) {
            Flash::error('Tài khoản cần mở thành viên (Active) mới có thể đăng bài.');
            $this->redirect('/forum');
            return;
        }

        $title = trim((string) (Request::post('tieude', '')));
        $rawHtml = trim((string) (Request::post('noidung', '')));
        $category = (int) (Request::post('theloai', 4));

        $isAdmin = (int) ($user['is_admin'] ?? 0) === 1;
        $adminPinVerified = true;
        if ($isAdmin) {
            $acc = \App\Repositories\AccountRepository::findById((int) $user['id']);
            if (!$acc || empty($acc['pin'])) {
                Flash::error('Tài khoản Admin cần cài đặt mã PIN trước khi tạo bài viết.');
                $this->redirect('/account#security');
                return;
            }
            $adminPinVerified = AuthService::isAdminPinVerified();
        }
        $dailyLimit = max(1, (int) Config::get('forum.daily_post_limit', 1));
        if (!$isAdmin && PostRepository::countTodayByAccount((int) $user['id']) >= $dailyLimit) {
            Flash::error("Mỗi ngày bạn chỉ được đăng tối đa {$dailyLimit} bài viết.");
            $this->redirect('/forum');
            return;
        }

        if (!$isAdmin) {
            $category = 4;
        } elseif (!array_key_exists($category, PostRepository::CATEGORIES)) {
            $category = 4;
        }

        $titleMin = (int) Config::get('forum.title_min', 5);
        $titleMax = (int) Config::get('forum.title_max', 120);
        $contentMin = (int) Config::get('forum.content_min', 10);
        $contentMax = (int) Config::get('forum.content_max', 5000);

        $titleLen = mb_strlen($title, 'UTF-8');
        if ($titleLen < $titleMin || $titleLen > $titleMax) {
            Flash::error("Tiêu đề phải từ {$titleMin} đến {$titleMax} ký tự.");
            $this->redirect('/forum/create');
            return;
        }

        if (mb_strlen($rawHtml, 'UTF-8') > 30000) {
            Flash::error('Dung lượng bài viết vượt quá giới hạn cho phép.');
            $this->redirect('/forum/create');
            return;
        }

        $cleanHtml = $isAdmin
            ? HtmlSanitizer::clean($rawHtml)
            : nl2br(e($rawHtml), false);
        $plainText = trim(html_entity_decode(strip_tags($cleanHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $plainLen = mb_strlen($plainText, 'UTF-8');

        if ($plainLen < $contentMin || $plainLen > $contentMax) {
            Flash::error("Nội dung bài viết phải từ {$contentMin} đến {$contentMax} ký tự.");
            $this->redirect('/forum/create');
            return;
        }

        if (ContentFilter::containsProfanity($title) || ContentFilter::containsProfanity($plainText)) {
            Flash::error('Tiêu đề hoặc nội dung chứa từ ngữ vi phạm tiêu chuẩn cộng đồng.');
            $this->redirect('/forum/create');
            return;
        }

        $postId = PostRepository::create((int) $user['id'], null, $title, $cleanHtml, $category);
        Flash::success('Đăng bài viết thành công.');
        $this->redirect('/forum/' . $postId);
    }

    public function edit(string $id): void
    {
        $postId = ctype_digit($id) ? (int) $id : 0;
        $post = $postId > 0 ? PostRepository::findPublishedById($postId) : null;
        if ($post === null) {
            Flash::error('Bài viết không tồn tại hoặc đã bị ẩn.');
            $this->redirect('/forum');
            return;
        }

        $user = auth();
        $isAdmin = $user !== null && (int) ($user['is_admin'] ?? 0) === 1;
        $isOwner = $user !== null && (int) $user['id'] === (int) $post['account_id'];
        if (!$isAdmin && !$isOwner) {
            Flash::error('Bạn không có quyền chỉnh sửa bài viết này.');
            $this->redirect('/forum/' . $postId);
            return;
        }

        if ($isAdmin && !$isOwner && !$this->requireAdminPinForForum('/forum/' . $postId . '/edit')) {
            return;
        }

        $adminPinVerified = $isAdmin ? AuthService::isAdminPinVerified() : true;

        $rawContent = (string) $post['noidung'];
        $editableContent = $isAdmin
            ? HtmlSanitizer::clean($rawContent)
            : html_entity_decode(
                strip_tags((string) preg_replace('#<br\s*/?>#i', "\n", $rawContent)),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            );

        $this->view('forum/edit', [
            'title'            => 'Chỉnh sửa bài viết - Diễn đàn',
            'post'             => $post,
            'editableContent'  => $editableContent,
            'categories'       => PostRepository::CATEGORIES,
            'user'             => $user,
            'isAdmin'          => $isAdmin,
            'adminPinVerified' => $adminPinVerified,
            'contentMin'       => (int) Config::get('forum.content_min', 10),
            'contentMax'       => (int) Config::get('forum.content_max', 5000),
            'styles'           => ['css/pages/forum.css'],
            'scripts'          => $isAdmin ? ['js/pages/forum-editor.js'] : [],
        ]);
    }

    public function update(string $id): void
    {
        $postId = ctype_digit($id) ? (int) $id : 0;
        $post = $postId > 0 ? PostRepository::findPublishedById($postId) : null;
        if ($post === null) {
            Flash::error('Bài viết không tồn tại hoặc đã bị ẩn.');
            $this->redirect('/forum');
            return;
        }

        $user = auth();
        $isAdmin = $user !== null && (int) ($user['is_admin'] ?? 0) === 1;
        $isOwner = $user !== null && (int) $user['id'] === (int) $post['account_id'];
        if (!$isAdmin && !$isOwner) {
            Flash::error('Bạn không có quyền chỉnh sửa bài viết này.');
            $this->redirect('/forum/' . $postId);
            return;
        }

        $title = trim((string) Request::post('tieude', ''));
        $rawHtml = trim((string) Request::post('noidung', ''));
        $category = (int) Request::post('theloai', (int) $post['theloai']);

        if (!$isAdmin) {
            $category = (int) $post['theloai'];
        } elseif (!array_key_exists($category, PostRepository::CATEGORIES)) {
            $category = (int) $post['theloai'];
        }

        $usesAdminPrivilege = $isAdmin && (
            !$isOwner
            || $category !== (int) $post['theloai']
            || $rawHtml !== strip_tags($rawHtml)
        );
        if ($usesAdminPrivilege && !$this->requireAdminPinForForum('/forum/' . $postId . '/edit')) {
            return;
        }

        $titleMin = (int) Config::get('forum.title_min', 5);
        $titleMax = (int) Config::get('forum.title_max', 120);
        $contentMin = (int) Config::get('forum.content_min', 10);
        $contentMax = (int) Config::get('forum.content_max', 5000);

        $titleLen = mb_strlen($title, 'UTF-8');
        if ($titleLen < $titleMin || $titleLen > $titleMax) {
            Flash::error("Tiêu đề phải từ {$titleMin} đến {$titleMax} ký tự.");
            $this->redirect('/forum/' . $postId . '/edit');
            return;
        }

        if (mb_strlen($rawHtml, 'UTF-8') > 30000) {
            Flash::error('Dung lượng bài viết vượt quá giới hạn cho phép.');
            $this->redirect('/forum/' . $postId . '/edit');
            return;
        }

        $cleanHtml = $isAdmin
            ? HtmlSanitizer::clean($rawHtml)
            : nl2br(e($rawHtml), false);
        $plainText = trim(html_entity_decode(strip_tags($cleanHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $plainLen = mb_strlen($plainText, 'UTF-8');

        if ($plainLen < $contentMin || $plainLen > $contentMax) {
            Flash::error("Nội dung bài viết phải từ {$contentMin} đến {$contentMax} ký tự.");
            $this->redirect('/forum/' . $postId . '/edit');
            return;
        }

        if (ContentFilter::containsProfanity($title) || ContentFilter::containsProfanity($plainText)) {
            Flash::error('Tiêu đề hoặc nội dung chứa từ ngữ vi phạm tiêu chuẩn cộng đồng.');
            $this->redirect('/forum/' . $postId . '/edit');
            return;
        }

        PostRepository::update($postId, $title, $cleanHtml, $category);
        Flash::success('Đã cập nhật bài viết thành công.');
        $this->redirect('/forum/' . $postId);
    }

    public function uploadImage(): void
    {
        $user = auth();
        if ($user === null || (int) ($user['is_admin'] ?? 0) !== 1) {
            $this->json(['error' => 'Chỉ quản trị viên mới có quyền tải ảnh lên.'], 403);
            return;
        }

        $result = ForumImageService::store(Request::file('image'));
        if (!$result['ok']) {
            $this->json(['error' => $result['error'] ?? 'Lỗi tải ảnh.'], (int) ($result['status'] ?? 400));
            return;
        }

        $this->json(['url' => $result['url']]);
    }

    public function comment(string $id): void
    {
        $postId = ctype_digit($id) ? (int) $id : 0;
        if ($postId <= 0) {
            $this->redirect('/forum');
            return;
        }

        $user = auth();
        if (!$this->canParticipate($user)) {
            Flash::error('Tài khoản cần mở thành viên (Active) mới có thể bình luận.');
            $this->redirect('/forum/' . $postId);
            return;
        }

        $post = PostRepository::findPublishedById($postId);
        if ($post === null) {
            Flash::error('Bài viết không tồn tại.');
            $this->redirect('/forum');
            return;
        }

        $content = trim((string) (Request::post('noidung', '')));
        $commentMin = (int) Config::get('forum.comment_min', 2);
        $commentMax = (int) Config::get('forum.comment_max', 1000);
        $len = mb_strlen($content, 'UTF-8');

        if ($len < $commentMin || $len > $commentMax) {
            Flash::error("Bình luận phải từ {$commentMin} đến {$commentMax} ký tự.");
            $this->redirect('/forum/' . $postId);
            return;
        }

        if (ContentFilter::containsProfanity($content)) {
            Flash::error('Bình luận chứa từ ngữ vi phạm tiêu chuẩn cộng đồng.');
            $this->redirect('/forum/' . $postId . '#comments');
            return;
        }

        $parentId = (int) (Request::post('parent_id', 0));
        if ($parentId > 0) {
            $validParent = PostRepository::findValidParentComment($parentId, $postId);
            if ($validParent === null) {
                Flash::error('Bình luận gốc không hợp lệ.');
                $this->redirect('/forum/' . $postId);
                return;
            }
        } else {
            $parentId = 0;
        }

        PostRepository::createComment($postId, (int) $user['id'], null, $content, $parentId);
        Flash::success('Đã gửi bình luận.');
        $this->redirect('/forum/' . $postId . '#comments');
    }

    public function like(string $id): void
    {
        $postId = ctype_digit($id) ? (int) $id : 0;
        $isAjax = Request::wantsJson();

        if ($postId <= 0) {
            if ($isAjax) {
                $this->json(['error' => 'Bài viết không hợp lệ.'], 400);
                return;
            }
            $this->redirect('/forum');
            return;
        }

        $user = auth();
        $post = PostRepository::findPublishedById($postId);
        if ($user === null || $post === null) {
            if ($isAjax) {
                $this->json(['error' => 'Bài viết không tồn tại.'], 404);
                return;
            }
            $this->redirect('/forum');
            return;
        }

        $result = PostRepository::toggleLike($postId, (int) $user['id']);

        if ($isAjax) {
            $this->json($result);
            return;
        }

        $this->redirect('/forum/' . $postId);
    }

    public function pin(string $id): void
    {
        $postId = ctype_digit($id) ? (int) $id : 0;
        if ($postId <= 0) {
            $this->redirect('/forum');
            return;
        }

        if (PostRepository::togglePin($postId)) {
            Flash::success('Đã cập nhật trạng thái ghim bài viết.');
        }

        $this->redirect('/forum/' . $postId);
    }

    public function delete(string $id): void
    {
        $postId = ctype_digit($id) ? (int) $id : 0;
        if ($postId <= 0) {
            $this->redirect('/forum');
            return;
        }

        $post = PostRepository::findPublishedById($postId);
        if ($post === null) {
            $this->redirect('/forum');
            return;
        }

        $user = auth();
        $isAdmin = $user !== null && (int) ($user['is_admin'] ?? 0) === 1;
        $isOwner = $user !== null && (int) $user['id'] === (int) $post['account_id'];

        if (!$isAdmin && !$isOwner) {
            Flash::error('Bạn không có quyền xóa bài viết này.');
            $this->redirect('/forum/' . $postId);
            return;
        }

        if ($isAdmin && !$isOwner && !$this->requireAdminPinForForum('/forum/' . $postId)) {
            return;
        }

        PostRepository::softDelete($postId);
        Flash::success('Đã xóa bài viết.');
        $this->redirect('/forum');
    }

    public function deleteComment(string $commentId): void
    {
        $cid = ctype_digit($commentId) ? (int) $commentId : 0;
        if ($cid <= 0) {
            $this->redirect('/forum');
            return;
        }

        $fallbackPostId = (int) (Request::post('post_id', 0));
        $fallbackUrl = $fallbackPostId > 0 ? '/forum/' . $fallbackPostId : '/forum';

        $user = auth();
        if ($user === null) {
            $this->redirect($fallbackUrl);
            return;
        }

        $isAdmin = (int) ($user['is_admin'] ?? 0) === 1;
        $commentMeta = PostRepository::findCommentMeta($cid);
        if ($commentMeta === null) {
            Flash::error('Không thể xóa bình luận này.');
            $this->redirect($fallbackUrl);
            return;
        }

        $isOwner = (int) $user['id'] === $commentMeta['account_id'];
        if ($isAdmin && !$isOwner) {
            $redirectTarget = '/forum/' . $commentMeta['post_id'] . '#comments';
            if (!$this->requireAdminPinForForum($redirectTarget)) {
                return;
            }
        }

        $postId = PostRepository::deleteCommentWithReplies($cid, (int) $user['id'], $isAdmin);

        if ($postId === null) {
            Flash::error('Không thể xóa bình luận này.');
            $this->redirect($fallbackUrl);
            return;
        }

        Flash::success('Đã xóa bình luận.');
        $this->redirect('/forum/' . $postId . '#comments');
    }

    /** @param array<string, mixed>|null $user */
    private function canParticipate(?array $user): bool
    {
        if ($user === null) {
            return false;
        }

        return (int) ($user['active'] ?? 0) === 1 || (int) ($user['is_admin'] ?? 0) === 1;
    }

    private function requireAdminPinForForum(string $redirectBack): bool
    {
        if (AuthService::isAdminPinVerified()) {
            return true;
        }

        Session::set('_admin_pin_redirect', $redirectBack);
        Flash::error('Vui lòng xác thực mã PIN Admin trước khi thực hiện thao tác quản trị.');
        $this->redirect('/?admin_pin=1');
        return false;
    }
}
