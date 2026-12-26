<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Core\Request;
use App\Repositories\Admin\AdminAuditRepository;

/**
 * Ghi nhận nhật ký thao tác quản trị có cấu trúc vào bảng admin_audit_logs.
 */
class AdminAuditService
{
    /**
     * @param array<string, mixed> $detail
     */
    public static function record(
        string $action,
        string $targetType,
        int|string $targetId,
        array $detail = []
    ): void {
        $user = auth();
        $adminId = is_array($user) ? (int) ($user['id'] ?? 0) : 0;
        $adminUsername = is_array($user) ? (string) ($user['username'] ?? 'Admin') : 'System';

        AdminAuditRepository::insert(
            $adminId,
            $adminUsername,
            $action,
            $targetType,
            (string) $targetId,
            $detail,
            Request::ip()
        );
    }
}
