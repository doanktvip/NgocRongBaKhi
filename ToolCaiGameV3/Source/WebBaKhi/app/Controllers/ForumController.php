<?php

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Paginator;
use App\Core\View;
use App\Models\Post;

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

        $result = Post::paginatePublished($page, $perPage, $category, $keyword);
        $paginator = new Paginator($result['total'], $perPage, $page);

        $queryParams = [];
        if ($category !== null) {
            $queryParams['cat'] = $category;
        }
        if ($keyword !== '') {
            $queryParams['q'] = $keyword;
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

        $viewed = $_SESSION['_viewed_posts'] ?? [];
        if (!is_array($viewed)) {
            $viewed = [];
        }
        if (!in_array($postId, $viewed, true)) {
            Post::incrementViews($postId);
            $viewed[] = $postId;
            $_SESSION['_viewed_posts'] = $viewed;
            $post['views'] = (int) $post['views'] + 1;
        }

        $liked = $_SESSION['_liked_posts'] ?? [];
        $hasLiked = is_array($liked) && in_array($postId, $liked, true);

        $allComments = Post::getComments($postId);
        $rootComments = [];
        $repliesByParent = [];
        foreach ($allComments as $c) {
            $parentId = (int) $c['parent_id'];
            if ($parentId === 0) {
                $rootComments[] = $c;
            } else {
                $repliesByParent[$parentId][] = $c;
            }
        }

        $user = auth();

        View::render('forum/show', [
            'title' => $post['tieude'] . ' - Diễn đàn',
            'post' => $post,
            'rootComments' => $rootComments,
            'repliesByParent' => $repliesByParent,
            'totalComments' => count($allComments),
            'hasLiked' => $hasLiked,
            'user' => $user,
            'canComment' => $this->canParticipate($user),
            'isAdmin' => $user !== null && (int) ($user['is_admin'] ?? 0) === 1,
            'isOwner' => $user !== null && (int) $user['id'] === (int) $post['account_id'],
            'styles' => ['css/pages/forum.css'],
        ]);
    }

    public function store(): void
    {
        if (!Csrf::verifyToken($_POST['_token'] ?? null)) {
            Flash::error('Phiên làm việc đã hết hạn. Vui lòng thử lại.');
            $this->redirect('/forum');
            return;
        }

        $user = auth();
        if (!$this->canParticipate($user)) {
            Flash::error('Tài khoản cần mở thành viên (Active) mới có thể đăng bài.');
            $this->redirect('/forum');
            return;
        }

        $title = trim((string) ($_POST['tieude'] ?? ''));
        $content = trim((string) ($_POST['noidung'] ?? ''));
        $category = (int) ($_POST['theloai'] ?? 4);

        if (!array_key_exists($category, Post::CATEGORIES)) {
            $category = 4;
        }
        $isAdmin = (int) ($user['is_admin'] ?? 0) === 1;
        if ($category === 0 && !$isAdmin) {
            $category = 4;
        }

        $titleMin = (int) Config::get('forum.title_min', 5);
        $titleMax = (int) Config::get('forum.title_max', 120);
        $contentMin = (int) Config::get('forum.content_min', 10);
        $contentMax = (int) Config::get('forum.content_max', 5000);

        $titleLen = mb_strlen($title, 'UTF-8');
        $contentLen = mb_strlen($content, 'UTF-8');

        if ($titleLen < $titleMin || $titleLen > $titleMax) {
            Flash::error("Tiêu đề phải từ {$titleMin} đến {$titleMax} ký tự.");
            $this->redirect('/forum');
            return;
        }

        if ($contentLen < $contentMin || $contentLen > $contentMax) {
            Flash::error("Nội dung bài viết phải từ {$contentMin} đến {$contentMax} ký tự.");
            $this->redirect('/forum');
            return;
        }

        $postId = Post::create((int) $user['id'], null, $title, $content, $category);
        Flash::success('Đăng bài viết thành công.');
        $this->redirect('/forum/' . $postId);
    }

    public function comment(string $id): void
    {
        $postId = ctype_digit($id) ? (int) $id : 0;
        if ($postId <= 0) {
            $this->redirect('/forum');
            return;
        }

        if (!Csrf::verifyToken($_POST['_token'] ?? null)) {
            Flash::error('Phiên làm việc đã hết hạn. Vui lòng thử lại.');
            $this->redirect('/forum/' . $postId);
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
        $this->redirect('/forum/' . $postId);
    }

    public function like(string $id): void
    {
        $postId = ctype_digit($id) ? (int) $id : 0;
        if ($postId <= 0) {
            $this->redirect('/forum');
            return;
        }

        if (!Csrf::verifyToken($_POST['_token'] ?? null)) {
            Flash::error('Phiên làm việc đã hết hạn.');
            $this->redirect('/forum/' . $postId);
            return;
        }

        $post = Post::findPublishedById($postId);
        if ($post === null) {
            $this->redirect('/forum');
            return;
        }

        $liked = $_SESSION['_liked_posts'] ?? [];
        if (!is_array($liked)) {
            $liked = [];
        }

        if (!in_array($postId, $liked, true)) {
            Post::incrementLikes($postId);
            $liked[] = $postId;
            $_SESSION['_liked_posts'] = $liked;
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

        if (!Csrf::verifyToken($_POST['_token'] ?? null)) {
            Flash::error('Phiên làm việc đã hết hạn.');
            $this->redirect('/forum/' . $postId);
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

        if (!Csrf::verifyToken($_POST['_token'] ?? null)) {
            Flash::error('Phiên làm việc đã hết hạn.');
            $this->redirect('/forum/' . $postId);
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

        if (!Csrf::verifyToken($_POST['_token'] ?? null)) {
            Flash::error('Phiên làm việc đã hết hạn.');
            $this->redirect($fallbackUrl);
            return;
        }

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
        $this->redirect('/forum/' . $postId);
    }

    private function canParticipate(?array $user): bool
    {
        if ($user === null) {
            return false;
        }

        return (int) ($user['active'] ?? 0) === 1 || (int) ($user['is_admin'] ?? 0) === 1;
    }
}
