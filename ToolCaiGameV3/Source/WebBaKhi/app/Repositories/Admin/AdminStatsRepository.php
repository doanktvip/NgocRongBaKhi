<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;

class AdminStatsRepository
{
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
            'SELECT bt.id, bt.account_id, bt.bank_name, bt.amount, bt.hong_ngoc_nhan, bt.status, bt.created_at,
                    a.username
             FROM bank_transfers bt
             LEFT JOIN account a ON a.id = bt.account_id
             ORDER BY bt.id DESC
             LIMIT 8'
        );
        $recentTransfers = $txStmt ? ($txStmt->fetchAll() ?: []) : [];

        return [
            'total_accounts'   => (int) ($acc['total_accounts'] ?? 0),
            'online_accounts'  => (int) ($acc['online_accounts'] ?? 0),
            'banned_accounts'  => (int) ($acc['banned_accounts'] ?? 0),
            'total_topup'      => (int) ($acc['total_topup'] ?? 0),
            'total_posts'      => $totalPosts,
            'recent_transfers' => $recentTransfers,
        ];
    }
}
