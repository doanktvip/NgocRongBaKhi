<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\FileCache;
use App\Services\TopupService;
use PDO;
use PDOException;

class TopupRepository
{
    public const PACKAGES_CACHE_KEY = 'topup:packages:active';
    private const PACKAGES_CACHE_TTL = 300;

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public static function paginateTransfersByAccount(int $accountId, int $page, int $perPage = 10): array
    {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM bank_transfers WHERE account_id = ?');
        $cntStmt->execute([$accountId]);
        $total = (int) $cntStmt->fetchColumn();

        $stmt = $pdo->prepare(
            'SELECT id, transaction_id, amount, hong_ngoc_nhan, description, bank_name, status, is_credited, created_at
             FROM bank_transfers
             WHERE account_id = ?
             ORDER BY id DESC
             LIMIT ? OFFSET ?'
        );
        $stmt->bindValue(1, $accountId, PDO::PARAM_INT);
        $stmt->bindValue(2, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll() ?: [],
            'total' => $total,
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public static function paginateExchangesByAccount(int $accountId, int $page, int $perPage = 10): array
    {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM vnd_exchange_logs WHERE account_id = ?');
        $cntStmt->execute([$accountId]);
        $total = (int) $cntStmt->fetchColumn();

        $stmt = $pdo->prepare(
            'SELECT id, package_id, package_name, vnd_spent, hong_ngoc_received, created_at
             FROM vnd_exchange_logs
             WHERE account_id = ?
             ORDER BY id DESC
             LIMIT ? OFFSET ?'
        );
        $stmt->bindValue(1, $accountId, PDO::PARAM_INT);
        $stmt->bindValue(2, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll() ?: [],
            'total' => $total,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getActivePackages(): array
    {
        $data = (new FileCache())->remember(
            self::PACKAGES_CACHE_KEY,
            self::PACKAGES_CACHE_TTL,
            static function (): array {
                $pdo = Database::getInstance();
                $stmt = $pdo->query(
                    'SELECT id, name, vnd_cost, hong_ngoc, badge, sort_order
                     FROM hong_ngoc_packages
                     WHERE is_active = 1
                     ORDER BY sort_order ASC, vnd_cost ASC, id ASC'
                );

                return $stmt ? ($stmt->fetchAll() ?: []) : [];
            }
        );

        return is_array($data) ? $data : [];
    }

    public static function forgetPackagesCache(): void
    {
        (new FileCache())->forget(self::PACKAGES_CACHE_KEY);
    }

    /**
     * Ghi nhận giao dịch chuyển khoản SePay vào bank_transfers (luôn hong_ngoc_nhan = 0).
     *
     * @return array{status: string, transfer_id?: int, username?: string, server_login?: int}
     */
    public static function recordIncomingTransfer(
        string $transactionId,
        int $accountId,
        int $amount,
        string $description,
        string $bankName
    ): array {
        try {
            return Database::transaction(function (PDO $pdo) use ($transactionId, $accountId, $amount, $description, $bankName): array {
                $dupStmt = $pdo->prepare(
                    'SELECT id FROM bank_transfers WHERE transaction_id = ? LIMIT 1 FOR UPDATE'
                );
                $dupStmt->execute([$transactionId]);
                if ($dupStmt->fetch()) {
                    return ['status' => 'duplicate'];
                }

                $accStmt = $pdo->prepare(
                    'SELECT id, username, server_login FROM account WHERE id = ? LIMIT 1 FOR UPDATE'
                );
                $accStmt->execute([$accountId]);
                $acc = $accStmt->fetch();
                if (!is_array($acc)) {
                    return ['status' => 'account_not_found'];
                }

                $username    = (string) $acc['username'];
                $serverLogin = (int) ($acc['server_login'] ?? -1);
                $safeDesc    = mb_substr(trim($description), 0, 255);
                $safeBank    = mb_substr(trim($bankName), 0, 50);

                if ($serverLogin <= 0) {
                    $updAcc = $pdo->prepare(
                        'UPDATE account SET vnd = vnd + ?, tongnap = tongnap + ? WHERE id = ?'
                    );
                    $updAcc->execute([$amount, $amount, $accountId]);

                    $ins = $pdo->prepare(
                        'INSERT INTO bank_transfers
                            (transaction_id, account_id, username, amount, hong_ngoc_nhan, description, bank_name, status, is_credited)
                         VALUES (?, ?, ?, ?, 0, ?, ?, 1, 1)'
                    );
                    $ins->execute([$transactionId, $accountId, $username, $amount, $safeDesc, $safeBank]);

                    return [
                        'status'       => 'credited',
                        'transfer_id'  => (int) $pdo->lastInsertId(),
                        'username'     => $username,
                        'server_login' => -1,
                    ];
                }

                $ins = $pdo->prepare(
                    'INSERT INTO bank_transfers
                        (transaction_id, account_id, username, amount, hong_ngoc_nhan, description, bank_name, status, is_credited)
                     VALUES (?, ?, ?, ?, 0, ?, ?, 0, 0)'
                );
                $ins->execute([$transactionId, $accountId, $username, $amount, $safeDesc, $safeBank]);

                return [
                    'status'       => 'pending_online',
                    'transfer_id'  => (int) $pdo->lastInsertId(),
                    'username'     => $username,
                    'server_login' => $serverLogin,
                ];
            });
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return ['status' => 'duplicate'];
            }
            throw $e;
        }
    }

    /**
     * Quy đổi VNĐ -> Hồng Ngọc theo gói trong bảng hong_ngoc_packages (transaction nguyên tử).
     *
     * @return array{status: string, package_name?: string, vnd_spent?: int, hong_ngoc_received?: int, vnd?: int, hong_ngoc?: int, required?: int}
     */
    public static function exchangeVndToHongNgoc(int $accountId, int $packageId, int $promoPercent = 0): array
    {
        return Database::transaction(function (PDO $pdo) use ($accountId, $packageId, $promoPercent): array {
            $pkgStmt = $pdo->prepare(
                'SELECT id, name, vnd_cost, hong_ngoc
                 FROM hong_ngoc_packages
                 WHERE id = ? AND is_active = 1
                 LIMIT 1'
            );
            $pkgStmt->execute([$packageId]);
            $pkg = $pkgStmt->fetch();
            if (!is_array($pkg)) {
                return ['status' => 'package_not_found'];
            }

            $vndCost      = max(0, (int) $pkg['vnd_cost']);
            $baseHongNgoc = max(0, (int) $pkg['hong_ngoc']);
            $packageName  = (string) $pkg['name'];

            $accStmt = $pdo->prepare(
                'SELECT id, username, vnd, hong_ngoc, server_login
                 FROM account
                 WHERE id = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $accStmt->execute([$accountId]);
            $acc = $accStmt->fetch();
            if (!is_array($acc)) {
                return ['status' => 'account_not_found'];
            }

            if ((int) ($acc['server_login'] ?? -1) > 0) {
                return ['status' => 'online'];
            }

            $currentVnd      = (int) ($acc['vnd'] ?? 0);
            $currentHongNgoc = (int) ($acc['hong_ngoc'] ?? 0);
            if ($currentVnd < $vndCost) {
                return [
                    'status'   => 'insufficient',
                    'vnd'      => $currentVnd,
                    'required' => $vndCost,
                ];
            }

            $received = TopupService::calculateExchangeHongNgoc($baseHongNgoc, $promoPercent);

            $upd = $pdo->prepare(
                'UPDATE account
                 SET vnd = vnd - ?, hong_ngoc = hong_ngoc + ?
                 WHERE id = ?'
            );
            $upd->execute([$vndCost, $received, $accountId]);

            $log = $pdo->prepare(
                'INSERT INTO vnd_exchange_logs
                    (account_id, username, package_id, package_name, vnd_spent, hong_ngoc_received)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $log->execute([
                $accountId,
                (string) $acc['username'],
                (int) $pkg['id'],
                $packageName,
                $vndCost,
                $received,
            ]);

            return [
                'status'             => 'ok',
                'package_name'       => $packageName,
                'vnd_spent'          => $vndCost,
                'hong_ngoc_received' => $received,
                'vnd'                => $currentVnd - $vndCost,
                'hong_ngoc'          => $currentHongNgoc + $received,
            ];
        });
    }
}
