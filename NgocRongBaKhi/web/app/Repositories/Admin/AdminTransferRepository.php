<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use PDO;

class AdminTransferRepository
{
    public const STATUS_REJECTED = -1;
    public const STATUS_PENDING  = 0;
    public const STATUS_APPROVED = 1;
    public const STATUS_SYNCING  = 2;

    public static function buildSyncIdempotencyKey(int $transferId): string
    {
        return 'transfer_' . $transferId;
    }

    /** @return array{items: array<int, array<string, mixed>>, total: int, total_amount: int} */
    public static function paginate(
        int $page,
        int $perPage = 20,
        string $keyword = '',
        string $status = 'all',
        string $credited = 'all'
    ): array {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $conditions = [];
        $params = [];

        if ($keyword !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
            $conditions[] = "(transaction_id LIKE ? ESCAPE '\\\\' OR username LIKE ? ESCAPE '\\\\')";
            $params[] = '%' . $escaped . '%';
            $params[] = '%' . $escaped . '%';
        }

        if (in_array($status, ['2', '1', '0', '-1'], true)) {
            $conditions[] = 'status = ?';
            $params[] = (int) $status;
        }

        if (in_array($credited, ['1', '0'], true)) {
            $conditions[] = 'is_credited = ?';
            $params[] = (int) $credited;
        }

        $where = empty($conditions) ? '' : ('WHERE ' . implode(' AND ', $conditions));

        $sumStmt = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS total_amount FROM bank_transfers {$where}");
        $sumStmt->execute($params);
        $summary = $sumStmt->fetch() ?: ['cnt' => 0, 'total_amount' => 0];

        $sql = "SELECT id, transaction_id, account_id, username, amount, hong_ngoc_nhan, description, bank_name, status, is_credited, created_at
                FROM bank_transfers
                {$where}
                ORDER BY id DESC
                LIMIT ? OFFSET ?";
        $stmt = $pdo->prepare($sql);
        $idx = 1;
        foreach ($params as $p) {
            $stmt->bindValue($idx++, $p, is_int($p) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items'        => $stmt->fetchAll() ?: [],
            'total'        => (int) ($summary['cnt'] ?? 0),
            'total_amount' => (int) ($summary['total_amount'] ?? 0),
        ];
    }

    public static function approve(int $id): string
    {
        return Database::transaction(function (PDO $pdo) use ($id): string {
            $txStmt = $pdo->prepare(
                'SELECT id, account_id, amount, hong_ngoc_nhan, status, is_credited
                 FROM bank_transfers
                 WHERE id = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $txStmt->execute([$id]);
            $tx = $txStmt->fetch();
            if (!$tx) {
                return 'not_found';
            }
            if ((int) $tx['status'] === self::STATUS_SYNCING && (int) $tx['is_credited'] === 0) {
                return 'syncing';
            }
            if ((int) $tx['status'] !== self::STATUS_PENDING || (int) $tx['is_credited'] === 1) {
                return 'already_processed';
            }

            $accountId = (int) $tx['account_id'];
            $accStmt = $pdo->prepare('SELECT id, server_login FROM account WHERE id = ? LIMIT 1 FOR UPDATE');
            $accStmt->execute([$accountId]);
            $acc = $accStmt->fetch();
            if (!$acc) {
                return 'account_not_found';
            }
            if ((int) ($acc['server_login'] ?? -1) > 0) {
                return 'online';
            }

            $amount       = max(0, (int) $tx['amount']);
            $hongNgocNhan = max(0, (int) $tx['hong_ngoc_nhan']);

            $updAcc = $pdo->prepare(
                'UPDATE account
                 SET vnd = vnd + ?, tongnap = tongnap + ?, hong_ngoc = hong_ngoc + ?
                 WHERE id = ?'
            );
            $updAcc->execute([$amount, $amount, $hongNgocNhan, $accountId]);

            $updTx = $pdo->prepare(
                'UPDATE bank_transfers
                 SET status = 1, is_credited = 1
                 WHERE id = ? AND status = 0 AND is_credited = 0'
            );
            $updTx->execute([$id]);

            return $updTx->rowCount() > 0 ? 'ok' : 'already_processed';
        });
    }

    public static function reject(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE bank_transfers SET status = -1 WHERE id = ? AND status = 0 AND is_credited = 0');
        $stmt->execute([$id]);

        return $stmt->rowCount() > 0;
    }

    /** @return array<string, mixed>|null */
    public static function findPendingWithAccount(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT bt.id, bt.account_id, bt.amount, bt.hong_ngoc_nhan, bt.status, bt.is_credited,
                    COALESCE(a.server_login, -1) AS server_login
             FROM bank_transfers bt
             LEFT JOIN account a ON a.id = bt.account_id
             WHERE bt.id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Khóa nguyên tử giao dịch trước khi gọi Java Server để chống cộng tiền 2 lần (Double Credit).
     * Chỉ chuyển từ status = 0 -> 2 (Đang đồng bộ) khi is_credited = 0.
     */
    public static function claimForOnlineSync(int $transferId): bool
    {
        if ($transferId <= 0) {
            return false;
        }
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE bank_transfers
             SET status = ?
             WHERE id = ? AND status = ? AND is_credited = 0'
        );
        $stmt->execute([self::STATUS_SYNCING, $transferId, self::STATUS_PENDING]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Trả giao dịch từ trạng thái Đang đồng bộ (2) về Chờ duyệt (0) khi chắc chắn chưa gửi được tới Java Server.
     */
    public static function releaseOnlineSyncClaim(int $transferId): bool
    {
        if ($transferId <= 0) {
            return false;
        }
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE bank_transfers
             SET status = ?
             WHERE id = ? AND status = ? AND is_credited = 0'
        );
        $stmt->execute([self::STATUS_PENDING, $transferId, self::STATUS_SYNCING]);

        return $stmt->rowCount() === 1;
    }

    public static function markApprovedAfterOnlineVndSync(int $id): string
    {
        return Database::transaction(function (PDO $pdo) use ($id): string {
            $txStmt = $pdo->prepare(
                'SELECT id, account_id, amount, hong_ngoc_nhan, status, is_credited
                 FROM bank_transfers
                 WHERE id = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $txStmt->execute([$id]);
            $tx = $txStmt->fetch();
            if (!$tx) {
                return 'not_found';
            }
            if ((int) $tx['status'] !== self::STATUS_SYNCING || (int) $tx['is_credited'] === 1) {
                return 'already_processed';
            }

            $accountId    = (int) $tx['account_id'];
            $amount       = max(0, (int) $tx['amount']);
            $hongNgocNhan = max(0, (int) $tx['hong_ngoc_nhan']);

            $updAcc = $pdo->prepare(
                'UPDATE account
                 SET tongnap = tongnap + ?, hong_ngoc = hong_ngoc + ?
                 WHERE id = ?'
            );
            $updAcc->execute([$amount, $hongNgocNhan, $accountId]);

            $updTx = $pdo->prepare(
                'UPDATE bank_transfers
                 SET status = ?, is_credited = 1
                 WHERE id = ? AND status = ? AND is_credited = 0'
            );
            $updTx->execute([self::STATUS_APPROVED, $id, self::STATUS_SYNCING]);

            return $updTx->rowCount() > 0 ? 'ok' : 'already_processed';
        });
    }
}
