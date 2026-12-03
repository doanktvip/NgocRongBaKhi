<?php

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Paginator;
use App\Core\View;
use App\Middlewares\RateLimitMiddleware;
use App\Models\Post;
use App\Services\ContentFilter;
use App\Services\HtmlSanitizer;

class ForumController extends Controller
{
    public function index(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = max(1, (int) Config::get('forum.per_page', 10));

        $rawCat = $_GET['cat'] ?? '';
        $category = ($rawCat !== '' && ctype_digit((string) $rawCat)) ? (int) $rawCat : null;
        if ($category !== null && !array_key_exists($category, Post::CATEGORIES)) {
            $category = null;
        }

        $keyword = trim((string) ($_GET['q'] ?? ''));
        if ($keyword !== '') {
            $searchLimiter = RateLimitMiddleware::forumSearch();
            if (!$searchLimiter()) {
                return;
            }
        }
        $sort = (string) ($_GET['sort'] ?? 'latest');
        if (!in_array($sort, ['latest', 'popular', 'most_commented'], true)) {
            $sort = 'latest';
        }

        $result = Post::paginatePublished($page, $perPage, $category, $keyword, $sort);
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

        View::render('forum/index', [
            'title' => 'Diễn đàn - Ngọc Rồng Bá Khí',
            'posts' => $result['items'],
            'paginator' => $paginator,
            'baseUrl' => $baseUrl,
            'categories' => Post::CATEGORIES,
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

        $post = Post::findPublishedById($postId);
        if ($post === null) {
            Flash::error('Bài viết không tồn tại hoặc đã bị ẩn.');
            $this->redirect('/forum');
            return;
        }

        $user = auth();
        $hasLiked = $user !== null && Post::hasLiked($postId, (int) $user['id']);

        $commentsPerPage = max(1, (int) Config::get('forum.comments_per_page', 10));
        $commentData = Post::paginateRootComments($postId, $commentsPerPage, 0);
        $totalComments = Post::countComments($postId);

        View::render('forum/show', [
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
        ]);
    }

    public function comments(string $id): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        $postId = ctype_digit($id) ? (int) $id : 0;
        if ($postId <= 0 || Post::findPublishedById($postId) === null) {
            http_response_code(404);
            echo json_encode(['error' => 'Bài viết không tồn tại.']);
            return;
        }

        $offset = max(0, (int) ($_GET['offset'] ?? 0));
        $limit = max(1, (int) Config::get('forum.comments_per_page', 10));
        $commentData = Post::paginateRootComments($postId, $limit, $offset);

        $user = auth();
        $canComment = $this->canParticipate($user);
        $isAdmin = $user !== null && (int) ($user['is_admin'] ?? 0) === 1;
        $repliesByParent = $commentData['repliesByParent'];

        ob_start();
        foreach ($commentData['roots'] as $comment) {
            View::render('forum/_comment_item', [
                'post' => ['id' => $postId],
                'comment' => $comment,
                'replies' => $repliesByParent[(int) $comment['id']] ?? [],
                'user' => $user,
                'canComment' => $canComment,
                'isAdmin' => $isAdmin,
            ], null);
        }
        $html = (string) ob_get_clean();

        echo json_encode([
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
        $dailyLimit = max(1, (int) Config::get('forum.daily_post_limit', 1));
        if (!$isAdmin && Post::countTodayByAccount((int) $user['id']) >= $dailyLimit) {
            Flash::error("Mỗi ngày bạn chỉ được đăng tối đa {$dailyLimit} bài viết.");
            $this->redirect('/forum');
            return;
        }

        View::render('forum/create', [
            'title' => 'Tạo bài viết mới - Diễn đàn',
            'categories' => Post::CATEGORIES,
            'user' => $user,
            'isAdmin' => $isAdmin,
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

        $title = trim((string) ($_POST['tieude'] ?? ''));
        $rawHtml = trim((string) ($_POST['noidung'] ?? ''));
        $category = (int) ($_POST['theloai'] ?? 4);

        $isAdmin = (int) ($user['is_admin'] ?? 0) === 1;
        $dailyLimit = max(1, (int) Config::get('forum.daily_post_limit', 1));
        if (!$isAdmin && Post::countTodayByAccount((int) $user['id']) >= $dailyLimit) {
            Flash::error("Mỗi ngày bạn chỉ được đăng tối đa {$dailyLimit} bài viết.");
            $this->redirect('/forum');
            return;
        }

        if (!$isAdmin) {
            $category = 4;
        } elseif (!array_key_exists($category, Post::CATEGORIES)) {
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

        $postId = Post::create((int) $user['id'], null, $title, $cleanHtml, $category);
        Flash::success('Đăng bài viết thành công.');
        $this->redirect('/forum/' . $postId);
    }

    public function uploadImage(): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        $user = auth();
        if ($user === null || (int) ($user['is_admin'] ?? 0) !== 1) {
            http_response_code(403);
            echo json_encode(['error' => 'Chỉ quản trị viên mới có quyền tải ảnh lên.']);
            return;
        }

        if (empty($_FILES['image']) || !is_array($_FILES['image'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Không tìm thấy tệp ảnh.']);
            return;
        }

        $file = $_FILES['image'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(['error' => 'Tải ảnh lên thất bại.']);
            return;
        }

        if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
            http_response_code(400);
            echo json_encode(['error' => 'Ảnh vượt quá giới hạn 2MB.']);
            return;
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ];
        if (!isset($mimeMap[$mime])) {
            http_response_code(400);
            echo json_encode(['error' => 'Chỉ hỗ trợ ảnh JPG, PNG, WEBP hoặc GIF.']);
            return;
        }

        $ext = $mimeMap[$mime];
        $subDir = date('Y/m');
        $targetDir = dirname(__DIR__, 2) . '/public/uploads/forum/' . $subDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            http_response_code(500);
            echo json_encode(['error' => 'Không thể tạo thư mục lưu ảnh.']);
            return;
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $targetPath = $targetDir . '/' . $filename;

        $saved = false;
        if ($ext === 'gif') {
            $saved = move_uploaded_file($tmpPath, $targetPath);
        } elseif ($ext === 'jpg' && function_exists('imagecreatefromjpeg')) {
            $img = @imagecreatefromjpeg($tmpPath);
            if ($img) {
                $saved = imagejpeg($img, $targetPath, 88);
                imagedestroy($img);
            }
        } elseif ($ext === 'png' && function_exists('imagecreatefrompng')) {
            $img = @imagecreatefrompng($tmpPath);
            if ($img) {
                imagealphablending($img, false);
                imagesavealpha($img, true);
                $saved = imagepng($img, $targetPath, 6);
                imagedestroy($img);
            }
        } elseif ($ext === 'webp' && function_exists('imagecreatefromwebp')) {
            $img = @imagecreatefromwebp($tmpPath);
            if ($img) {
                $saved = imagewebp($img, $targetPath, 88);
                imagedestroy($img);
            }
        } else {
            $saved = move_uploaded_file($tmpPath, $targetPath);
        }

        if (!$saved) {
            http_response_code(500);
            echo json_encode(['error' => 'Không thể xử lý tệp ảnh.']);
            return;
        }

        echo json_encode(['url' => url('uploads/forum/' . $subDir . '/' . $filename)]);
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

        $post = Post::findPublishedById($postId);
        if ($post === null) {
            Flash::error('Bài viết không tồn tại.');
            $this->redirect('/forum');
            return;
        }

        $content = trim((string) ($_POST['noidung'] ?? ''));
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

        $parentId = (int) ($_POST['parent_id'] ?? 0);
        if ($parentId > 0) {
            $validParent = Post::findValidParentComment($parentId, $postId);
            if ($validParent === null) {
                Flash::error('Bình luận gốc không hợp lệ.');
                $this->redirect('/forum/' . $postId);
                return;
            }
        } else {
            $parentId = 0;
        }

        Post::createComment($postId, (int) $user['id'], null, $content, $parentId);
        Flash::success('Đã gửi bình luận.');
        $this->redirect('/forum/' . $postId . '#comments');
    }

    public function like(string $id): void
    {
        $postId = ctype_digit($id) ? (int) $id : 0;
        $isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');

        if ($postId <= 0) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                http_response_code(400);
                echo json_encode(['error' => 'Bài viết không hợp lệ.']);
                return;
            }
            $this->redirect('/forum');
            return;
        }

        $user = auth();
        $post = Post::findPublishedById($postId);
        if ($user === null || $post === null) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                http_response_code(404);
                echo json_encode(['error' => 'Bài viết không tồn tại.']);
                return;
            }
            $this->redirect('/forum');
            return;
        }

        $result = Post::toggleLike($postId, (int) $user['id']);

        if ($isAjax) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode($result);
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

        if (Post::togglePin($postId)) {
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

        $post = Post::findPublishedById($postId);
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

        Post::softDelete($postId);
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

        $fallbackPostId = (int) ($_POST['post_id'] ?? 0);
        $fallbackUrl = $fallbackPostId > 0 ? '/forum/' . $fallbackPostId : '/forum';

        $user = auth();
        if ($user === null) {
            $this->redirect($fallbackUrl);
            return;
        }

        $isAdmin = (int) ($user['is_admin'] ?? 0) === 1;
        $postId = Post::deleteCommentWithReplies($cid, (int) $user['id'], $isAdmin);

        if ($postId === null) {
            Flash::error('Không thể xóa bình luận này.');
            $this->redirect($fallbackUrl);
            return;
        }

        Flash::success('Đã xóa bình luận.');
        $this->redirect('/forum/' . $postId . '#comments');
    }

    private function canParticipate(?array $user): bool
    {
        if ($user === null) {
            return false;
        }

        return (int) ($user['active'] ?? 0) === 1 || (int) ($user['is_admin'] ?? 0) === 1;
    }
}
