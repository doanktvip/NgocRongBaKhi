<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminContentRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\Admin\GameSyncQueue;
use App\Services\GameServerBridge;

class AdminContentController extends Controller
{
    public function index(): void
    {
        $eventPage    = max(1, (int) Request::query('epage', 1));
        $notifyPage   = max(1, (int) Request::query('npage', 1));
        $postPage     = max(1, (int) Request::query('page', 1));

        $eventPerPage  = max(1, (int) config('pagination.admin_events_per_page', 5));
        $notifyPerPage = max(1, (int) config('pagination.admin_notifies_per_page', 5));
        $postPerPage   = max(1, (int) config('pagination.admin_posts_per_page', 15));

        $eventData  = AdminContentRepository::paginateEvents($eventPage, $eventPerPage);
        $notifyData = AdminContentRepository::paginateNotifies($notifyPage, $notifyPerPage);
        $postData   = AdminContentRepository::paginatePosts($postPage, $postPerPage);

        $this->view('admin/content/index', [
            'title'           => 'Nội dung và Diễn đàn',
            'events'          => $eventData['items'],
            'eventPaginator'  => new Paginator($eventData['total'], $eventPage, $eventPerPage),
            'notifies'        => $notifyData['items'],
            'notifyPaginator' => new Paginator($notifyData['total'], $notifyPage, $notifyPerPage),
            'posts'           => $postData['items'],
            'paginator'       => new Paginator($postData['total'], $postPage, $postPerPage),
        ], 'layouts/admin');
    }

    public function storeEvent(): void
    {
        $name = trim((string) Request::post('name', ''));
        if ($name === '' || mb_strlen($name, 'UTF-8') > 255) {
            Flash::error('Tên sự kiện không hợp lệ.');
            $this->redirect('/admin/content');
            return;
        }

        AdminContentRepository::createEvent($name);
        Logger::info('Admin thêm sự kiện', ['name' => $name, 'admin' => auth()['username'] ?? '']);
        $sync = GameSyncQueue::syncOrQueue('events', (string) (auth()['username'] ?? ''));
        Flash::success('Đã thêm sự kiện mới. (' . $sync['message'] . ')');
        $this->redirect('/admin/content');
    }

    public function toggleEvent(string $id): void
    {
        $eventId = ctype_digit($id) ? (int) $id : 0;
        if ($eventId > 0 && AdminContentRepository::toggleEvent($eventId)) {
            $sync = GameSyncQueue::syncOrQueue('events', (string) (auth()['username'] ?? ''), [], ['event_id' => $eventId]);
            Flash::success('Đã cập nhật trạng thái sự kiện. (' . $sync['message'] . ')');
        }
        $this->redirect('/admin/content');
    }

    public function deleteEvent(string $id): void
    {
        $eventId = ctype_digit($id) ? (int) $id : 0;
        if ($eventId > 0 && AdminContentRepository::deleteEvent($eventId)) {
            AdminAuditService::record('content.delete', 'event', $eventId);
            $sync = GameSyncQueue::syncOrQueue('events', (string) (auth()['username'] ?? ''), [], ['event_id' => $eventId]);
            Flash::success('Đã xóa sự kiện. (' . $sync['message'] . ')');
        }
        $this->redirect('/admin/content');
    }

    public function storeNotify(): void
    {
        $name    = trim((string) Request::post('name', ''));
        $content = trim((string) Request::post('content', ''));
        if ($name === '' || $content === '') {
            Flash::error('Vui lòng nhập đầy đủ tiêu đề và nội dung thông báo.');
            $this->redirect('/admin/content');
            return;
        }

        AdminContentRepository::createNotify($name, $content);
        Logger::info('Admin thêm thông báo', ['name' => $name, 'admin' => auth()['username'] ?? '']);
        $sync = GameSyncQueue::syncOrQueue('notifies', (string) (auth()['username'] ?? ''));
        if ((int) Request::post('broadcast_now', 0) === 1) {
            GameServerBridge::broadcastAllActiveServers('/api/admin/broadcast', [
                'mode'    => 'ticker',
                'message' => $name . ': ' . $content,
            ]);
        }
        Flash::success('Đã thêm thông báo mới. (' . $sync['message'] . ')');
        $this->redirect('/admin/content');
    }

    public function deleteNotify(string $id): void
    {
        $notifyId = ctype_digit($id) ? (int) $id : 0;
        if ($notifyId > 0 && AdminContentRepository::deleteNotify($notifyId)) {
            AdminAuditService::record('content.delete', 'notify', $notifyId);
            $sync = GameSyncQueue::syncOrQueue('notifies', (string) (auth()['username'] ?? ''), [], ['notify_id' => $notifyId]);
            Flash::success('Đã xóa thông báo. (' . $sync['message'] . ')');
        }
        $this->redirect('/admin/content');
    }

    public function togglePostStatus(string $id): void
    {
        $postId = ctype_digit($id) ? (int) $id : 0;
        if ($postId > 0 && AdminContentRepository::togglePostStatus($postId)) {
            Flash::success('Đã cập nhật trạng thái hiển thị bài viết.');
        }
        $this->redirect('/admin/content');
    }

    public function togglePostPin(string $id): void
    {
        $postId = ctype_digit($id) ? (int) $id : 0;
        if ($postId > 0 && AdminContentRepository::togglePostPin($postId)) {
            Flash::success('Đã cập nhật trạng thái ghim bài viết.');
        }
        $this->redirect('/admin/content');
    }
}
