<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminAuditRepository;

class AdminAuditController extends Controller
{
    public function index(): void
    {
        $page     = max(1, (int) Request::query('page', 1));
        $perPage  = 25;
        $admin    = trim((string) Request::query('admin', ''));
        $action   = trim((string) Request::query('action', ''));
        $targetId = trim((string) Request::query('target', ''));
        $dateFrom = trim((string) Request::query('from', ''));
        $dateTo   = trim((string) Request::query('to', ''));

        $data = AdminAuditRepository::paginate($page, $perPage, $admin, $action, $targetId, $dateFrom, $dateTo);
        $paginator = new Paginator($data['total'], $page, $perPage);

        $query = [];
        if ($admin !== '') {
            $query['admin'] = $admin;
        }
        if ($action !== '') {
            $query['action'] = $action;
        }
        if ($targetId !== '') {
            $query['target'] = $targetId;
        }
        if ($dateFrom !== '') {
            $query['from'] = $dateFrom;
        }
        if ($dateTo !== '') {
            $query['to'] = $dateTo;
        }
        $baseUrl = '/admin/audit-logs' . ($query !== [] ? '?' . http_build_query($query) : '');

        $this->view('admin/audit-logs/index', [
            'title'      => 'Nhật ký quản trị (Audit Log)',
            'logs'       => $data['items'],
            'total'      => $data['total'],
            'tableReady' => $data['table_ready'],
            'paginator'  => $paginator,
            'baseUrl'    => $baseUrl,
            'actions'    => AdminAuditRepository::distinctActions(),
            'filters'    => [
                'admin'  => $admin,
                'action' => $action,
                'target' => $targetId,
                'from'   => $dateFrom,
                'to'     => $dateTo,
            ],
        ], 'layouts/admin');
    }
}
