<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Flash;
use App\Core\Session;
use App\Repositories\PostRepository;

class PostController extends Controller
{
    private PostRepository $postRepo;

    public function __construct()
    {
        $this->postRepo = new PostRepository();
    }

    public function index(): void
    {
        $posts = $this->postRepo->getAllForAdmin();

        $this->view('admin/posts', [
            'title' => 'Quản Lý Bài Viết & Thông Báo',
            'posts' => $posts
        ], 'layouts/admin');
    }

    public function store(): void
    {
        $title    = trim(Request::input('title', ''));
        $content  = trim(Request::input('content', ''));
        $category = trim(Request::input('category', 'notice'));
        $isPinned = (int) Request::input('is_pinned', 0);

        if (empty($title) || empty($content)) {
            Flash::error('Tiêu đề và nội dung bài viết không được để trống.');
            $this->redirect(url('/admin/posts'));
            return;
        }

        $adminId = (int) Session::get('user_id');
        $id = $this->postRepo->create([
            'title'      => $title,
            'content'    => $content,
            'category'   => $category,
            'is_pinned'  => $isPinned,
            'author_id'  => $adminId,
            'created_at' => date('Y-m-d H:i:s')
        ]);

        if ($id) {
            Flash::success('Đã xuất bản bài viết mới thành công.');
        } else {
            Flash::error('Lỗi khi lưu bài viết.');
        }

        $this->redirect(url('/admin/posts'));
    }

    public function togglePin(string $id): void
    {
        $postId = (int) $id;
        $this->postRepo->togglePin($postId);
        Flash::success('Đã cập nhật trạng thái ghim bài viết.');
        $this->redirect(url('/admin/posts'));
    }

    public function delete(string $id): void
    {
        $postId = (int) $id;
        $this->postRepo->delete($postId);
        Flash::success('Đã xóa bài viết thành công.');
        $this->redirect(url('/admin/posts'));
    }
}
