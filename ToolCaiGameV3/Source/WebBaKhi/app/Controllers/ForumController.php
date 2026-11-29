<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Flash;
use App\Core\Session;
use App\Repositories\PostRepository;
use App\Repositories\CommentRepository;
use App\Repositories\PlayerRepository;

class ForumController extends Controller
{
    private PostRepository $postRepo;
    private CommentRepository $commentRepo;
    private PlayerRepository $playerRepo;

    public function __construct()
    {
        $this->postRepo = new PostRepository();
        $this->commentRepo = new CommentRepository();
        $this->playerRepo = new PlayerRepository();
    }

    public function index(): void
    {
        $category = Request::input('category', 'all');
        $page = (int) Request::input('page', 1);
        $perPage = 15;

        $paginator = $this->postRepo->getPaginatedPosts($category, $page, $perPage);
        $pinnedPosts = $this->postRepo->getPinnedPosts(3);

        $this->view('forum/index', [
            'title'       => 'Diễn Đàn Cộng Đồng - Ngọc Rồng Ba Khí',
            'paginator'   => $paginator,
            'category'    => $category,
            'pinnedPosts' => $pinnedPosts
        ]);
    }

    public function show(string $id): void
    {
        $postId = (int) $id;
        $post = $this->postRepo->findById($postId);

        if (!$post) {
            $this->abort(404, 'Bài viết không tồn tại hoặc đã bị xóa.');
            return;
        }

        // Tăng lượt xem
        $this->postRepo->incrementViews($postId);

        // Lấy danh sách bình luận
        $comments = $this->commentRepo->getByPostId($postId);

        $this->view('forum/show', [
            'title'    => $post['title'] . ' - Diễn Đàn Ba Khí',
            'post'     => $post,
            'comments' => $comments
        ]);
    }

    public function comment(string $id): void
    {
        if (!Session::has('user_id')) {
            Flash::error('Vui lòng đăng nhập để bình luận.');
            $this->redirect(url('/login'));
            return;
        }

        $postId = (int) $id;
        $content = trim(Request::input('content', ''));

        if (mb_strlen($content) < 3) {
            Flash::error('Nội dung bình luận quá ngắn (tối thiểu 3 ký tự).');
            $this->redirect(url("/forum/{$postId}"));
            return;
        }

        $userId = (int) Session::get('user_id');
        $user = Session::get('user');

        // Tìm tên hiển thị (ưu tiên tên nhân vật trong game nếu có)
        $authorName = $user['username'] ?? 'Thành viên';
        $character = $this->playerRepo->findByAccountId($userId);
        if ($character && !empty($character['name'])) {
            $authorName = $character['name'];
        }

        $commentId = $this->commentRepo->create([
            'post_id'     => $postId,
            'account_id'  => $userId,
            'author_name' => $authorName,
            'content'     => $content
        ]);

        if ($commentId) {
            Flash::success('Đã gửi bình luận thành công.');
        } else {
            Flash::error('Không thể gửi bình luận, vui lòng thử lại.');
        }

        $this->redirect(url("/forum/{$postId}"));
    }
}
