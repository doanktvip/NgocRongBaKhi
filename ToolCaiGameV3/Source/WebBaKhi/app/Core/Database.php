<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use Throwable;

class Database
{
    private static ?PDO $instance = null;
    /** @var array<int, PDO> */
    private static array $serverConnections = [];

    private function __construct()
    {
    }
    private function __clone()
    {
    }

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $host     = env('DB_HOST', '127.0.0.1');
            $port     = env('DB_PORT', '3306');
            $database = env('DB_NAME', 'nrobakhi_common');
            $username = env('DB_USER', 'root');
            $password = env('DB_PASS', '');

            $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

            try {
                self::$instance = new PDO($dsn, $username, $password, self::pdoOptions());
            } catch (PDOException $e) {
                Logger::error('Database connection failure: ' . $e->getMessage());
                throw $e;
            }
        }

        return self::$instance;
    }

    public static function pdo(): PDO
    {
        return self::getInstance();
    }

    /**
     * Lấy danh sách máy chủ từ bảng `servers` trong DB chung.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getServers(bool $onlyActive = true): array
    {
        try {
            return (new FileCache())->remember($onlyActive ? 'servers:active' : 'servers:all', 300, static function () use ($onlyActive): array {
                $pdo = self::getInstance();
                $sql = $onlyActive
                    ? 'SELECT id, name, ip, port, db_name, exp_rate, is_active, is_maintenance FROM servers WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
                    : 'SELECT id, name, ip, port, db_name, exp_rate, is_active, is_maintenance FROM servers ORDER BY sort_order ASC, id ASC';
                $stmt = $pdo->query($sql);
                return $stmt ? ($stmt->fetchAll() ?: []) : [];
            });
        } catch (Throwable $e) {
            Logger::warning('Không thể đọc bảng servers: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Mở kết nối PDO tới DB riêng của một máy chủ cụ thể theo bảng `servers`.
     */
    public static function serverConnection(int $serverId = 1): PDO
    {
        if (isset(self::$serverConnections[$serverId])) {
            return self::$serverConnections[$serverId];
        }

        try {
            $commonPdo = self::getInstance();
            $row = (new FileCache())->remember("servers:config:{$serverId}", 300, static function () use ($commonPdo, $serverId) {
                $stmt = $commonPdo->prepare(
                    'SELECT db_host, db_port, db_name, db_user, db_pass FROM servers WHERE id = ? LIMIT 1'
                );
                $stmt->execute([$serverId]);
                return $stmt->fetch();
            });

            if (!is_array($row) || empty($row['db_name'])) {
                throw new \RuntimeException("Không tìm thấy cấu hình CSDL cho máy chủ #{$serverId}");
            }

            $commonDbName = (string) env('DB_NAME', 'nrobakhi_common');
            if (strcasecmp((string) $row['db_name'], $commonDbName) === 0) {
                self::$serverConnections[$serverId] = $commonPdo;
                return $commonPdo;
            }

            $host = !empty($row['db_host']) ? (string) $row['db_host'] : (string) env('DB_HOST', '127.0.0.1');
            $port = !empty($row['db_port']) ? (string) $row['db_port'] : (string) env('DB_PORT', '3306');
            $db   = (string) $row['db_name'];
            $user = isset($row['db_user']) && $row['db_user'] !== '' ? (string) $row['db_user'] : (string) env('DB_USER', 'root');
            $pass = isset($row['db_pass']) ? (string) $row['db_pass'] : (string) env('DB_PASS', '');

            $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
            self::$serverConnections[$serverId] = new PDO($dsn, $user, $pass, self::pdoOptions());

            return self::$serverConnections[$serverId];
        } catch (Throwable $e) {
            Logger::warning("Không thể kết nối DB riêng cho server #{$serverId}: " . $e->getMessage());
            throw new \RuntimeException("Không thể kết nối CSDL máy chủ #{$serverId}", 0, $e);
        }
    }

    /**
     * Xóa cache danh sách và cấu hình máy chủ.
     */
    public static function forgetServerCache(?int $serverId = null): void
    {
        (new FileCache())->forget('servers:active');
        (new FileCache())->forget('servers:all');
        if ($serverId !== null) {
            (new FileCache())->forget("servers:config:{$serverId}");
        }
    }

    /**
     * Bọc thực thi callback trong transaction trên DB riêng của máy chủ.
     */
    public static function serverTransaction(int $serverId, callable $fn): mixed
    {
        $pdo = self::serverConnection($serverId);
        $isExisting = $pdo->inTransaction();

        if (!$isExisting) {
            $pdo->beginTransaction();
        }

        try {
            $result = $fn($pdo);
            if (!$isExisting) {
                $pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if (!$isExisting && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Bọc thực thi callback trong transaction an toàn, tự động commit hoặc rollback
     */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::getInstance();
        $isExisting = $pdo->inTransaction();

        if (!$isExisting) {
            $pdo->beginTransaction();
        }

        try {
            $result = $fn($pdo);
            if (!$isExisting) {
                $pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if (!$isExisting && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array<int, mixed>
     */
    private static function pdoOptions(): array
    {
        $persistent = filter_var(env('DB_PERSISTENT', false), FILTER_VALIDATE_BOOLEAN);
        $timeout    = max(1, (int) env('DB_CONNECT_TIMEOUT', 3));

        return [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => $persistent,
            PDO::ATTR_TIMEOUT            => $timeout,
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
        ];
    }
}
