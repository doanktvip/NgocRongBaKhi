<?php

namespace App\Core;

use PDO;
use PDOException;
use Throwable;

class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $host     = env('DB_HOST', '127.0.0.1');
            $port     = env('DB_PORT', '3306');
            $database = env('DB_NAME', 'nrobakhi');
            $username = env('DB_USER', 'root');
            $password = env('DB_PASS', '');

            $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

            try {
                self::$instance = new PDO($dsn, $username, $password, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                ]);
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
     * Bọc thực thi callback trong transaction an toàn, tự động commit hoặc rollback
     */
    public static function transaction(callable $fn)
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
}
