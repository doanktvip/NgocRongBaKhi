<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use DateInterval;
use DateTimeImmutable;
use PDO;

class AdminStatsRepository
{
    public static function countPendingTransfers(): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query('SELECT COUNT(*) FROM bank_transfers WHERE status = 0');

        return $stmt ? (int) $stmt->fetchColumn() : 0;
    }

    /** @return array<string, mixed> */
    public static function getSummary(): array
    {
        $pdo = Database::getInstance();

        $accStmt = $pdo->query(
            'SELECT COUNT(*) AS total_accounts,
                    SUM(CASE WHEN server_login > 0 THEN 1 ELSE 0 END) AS online_accounts,
                    SUM(CASE WHEN ban = 1 THEN 1 ELSE 0 END) AS banned_accounts,
                    COALESCE(SUM(tongnap), 0) AS total_topup
             FROM account'
        );
        $acc = $accStmt ? ($accStmt->fetch() ?: []) : [];

        $postStmt = $pdo->query('SELECT COUNT(*) FROM posts WHERE trangthai = 0');
        $totalPosts = $postStmt ? (int) $postStmt->fetchColumn() : 0;

        $txStmt = $pdo->query(
            'SELECT bt.id, bt.account_id, bt.bank_name, bt.amount, bt.is_credited, bt.status, bt.created_at,
                    a.username
             FROM bank_transfers bt
             LEFT JOIN account a ON a.id = bt.account_id
             ORDER BY bt.id DESC
             LIMIT 8'
        );
        $recentTransfers = $txStmt ? ($txStmt->fetchAll() ?: []) : [];

        return [
            'total_accounts'    => (int) ($acc['total_accounts'] ?? 0),
            'online_accounts'   => (int) ($acc['online_accounts'] ?? 0),
            'banned_accounts'   => (int) ($acc['banned_accounts'] ?? 0),
            'total_topup'       => (int) ($acc['total_topup'] ?? 0),
            'pending_transfers' => self::countPendingTransfers(),
            'total_posts'       => $totalPosts,
            'recent_transfers'  => $recentTransfers,
        ];
    }

    /**
     * Thống kê doanh thu nạp thành công và tài khoản đăng ký mới theo từng ngày trong N ngày gần nhất.
     *
     * @return array{
     *     days: int,
     *     labels: array<int, string>,
     *     revenue: array<int, int>,
     *     transfers: array<int, int>,
     *     registrations: array<int, int>,
     *     total_revenue: int,
     *     total_transfers: int,
     *     total_registrations: int
     * }
     */
    public static function getDailySeries(int $days): array
    {
        $days = max(1, min(90, $days));
        $today = new DateTimeImmutable('today');
        $start = $today->sub(new DateInterval('P' . ($days - 1) . 'D'));
        $startDate = $start->format('Y-m-d');

        $revByDay = [];
        $txByDay = [];
        $regByDay = [];

        $pdo = Database::getInstance();

        $revStmt = $pdo->prepare(
            'SELECT DATE(created_at) AS day_key,
                    COALESCE(SUM(amount), 0) AS total_amount,
                    COUNT(*) AS tx_count
             FROM bank_transfers
             WHERE status = 1 AND is_credited = 1 AND created_at >= ?
             GROUP BY DATE(created_at)'
        );
        $revStmt->execute([$startDate . ' 00:00:00']);
        foreach ($revStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $k = (string) ($row['day_key'] ?? '');
            if ($k !== '') {
                $revByDay[$k] = (int) ($row['total_amount'] ?? 0);
                $txByDay[$k] = (int) ($row['tx_count'] ?? 0);
            }
        }

        $regStmt = $pdo->prepare(
            'SELECT DATE(create_time) AS day_key,
                    COUNT(*) AS acc_count
             FROM account
             WHERE create_time >= ?
             GROUP BY DATE(create_time)'
        );
        $regStmt->execute([$startDate . ' 00:00:00']);
        foreach ($regStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $k = (string) ($row['day_key'] ?? '');
            if ($k !== '') {
                $regByDay[$k] = (int) ($row['acc_count'] ?? 0);
            }
        }

        $labels = [];
        $revenue = [];
        $transfers = [];
        $registrations = [];
        $totalRevenue = 0;
        $totalTransfers = 0;
        $totalRegistrations = 0;

        for ($i = 0; $i < $days; $i++) {
            $d = $start->add(new DateInterval('P' . $i . 'D'));
            $key = $d->format('Y-m-d');
            $rev = $revByDay[$key] ?? 0;
            $tx = $txByDay[$key] ?? 0;
            $reg = $regByDay[$key] ?? 0;

            $labels[] = $d->format('d/m');
            $revenue[] = $rev;
            $transfers[] = $tx;
            $registrations[] = $reg;
            $totalRevenue += $rev;
            $totalTransfers += $tx;
            $totalRegistrations += $reg;
        }

        return [
            'days'                => $days,
            'labels'              => $labels,
            'revenue'             => $revenue,
            'transfers'           => $transfers,
            'registrations'       => $registrations,
            'total_revenue'       => $totalRevenue,
            'total_transfers'     => $totalTransfers,
            'total_registrations' => $totalRegistrations,
        ];
    }
}
