<?php
/**
 * SEAIT NSTP - Database Connection & Auto-Initializer (PDO + MySQL/XAMPP)
 * South East Asian Institute of Technology, Inc. (Tupi, South Cotabato)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Manila');

// Dynamic base path detection so the app works at /seait_nstp or /seait_nstp_act_app
if (!defined('BASE_URL')) {
    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? 'C:/xampp/htdocs'));
    $basePath = '';
    if ($docRoot && strpos($projectRoot, $docRoot) === 0) {
        $basePath = substr($projectRoot, strlen($docRoot));
    } else {
        $basePath = '/seait_nstp';
    }
    $basePath = rtrim($basePath, '/');
    define('BASE_URL', $basePath);
}

class Database {
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $envConfig = [];
        if (file_exists(__DIR__ . '/env.php')) {
            $loaded = include __DIR__ . '/env.php';
            if (is_array($loaded)) {
                $envConfig = $loaded;
            }
        }

        $host = $envConfig['DB_HOST'] ?? (getenv('DB_HOST') ?: '127.0.0.1');
        $port = $envConfig['DB_PORT'] ?? (getenv('DB_PORT') ?: '3306');
        $dbName = $envConfig['DB_NAME'] ?? (getenv('DB_NAME') ?: 'seait_nstp');
        $user = $envConfig['DB_USER'] ?? (getenv('DB_USER') ?: 'root');
        $pass = $envConfig['DB_PASS'] ?? (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

        try {
            try {
                // Connect directly to the database first (compatible with shared online web hosting)
                self::$pdo = new PDO("mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4", $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]);
            } catch (PDOException $firstEx) {
                // Local XAMPP fallback: auto-create database if it does not exist yet
                $initPdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                ]);
                $initPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

                self::$pdo = new PDO("mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4", $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]);
            }

            if (self::tablesMissing()) {
                self::runInstallSql();
            } elseif (self::v2TablesMissing()) {
                self::runMigrationV2Sql();
            }

            return self::$pdo;
        } catch (PDOException $e) {
            die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
        }
    }

    private static function tablesMissing(): bool {
        try {
            $stmt = self::$pdo->query("SHOW TABLES LIKE 'users'");
            if ($stmt->rowCount() === 0) {
                return true;
            }
            $count = (int)self::$pdo->query("SELECT COUNT(*) FROM `users`")->fetchColumn();
            return $count === 0;
        } catch (Exception $e) {
            return true;
        }
    }

    private static function runInstallSql(): void {
        $sqlPath = __DIR__ . '/../database/install.sql';
        if (!file_exists($sqlPath)) {
            $sqlPath = __DIR__ . '/../install.sql';
        }
        if (file_exists($sqlPath)) {
            $sql = file_get_contents($sqlPath);
            // Execute statement by statement safely
            self::$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
            self::$pdo->exec($sql);
            self::$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        }
    }

    private static function v2TablesMissing(): bool {
        try {
            $stmt = self::$pdo->query("SHOW TABLES LIKE 'learning_resources'");
            return $stmt->rowCount() === 0;
        } catch (Exception $e) {
            return true;
        }
    }

    private static function runMigrationV2Sql(): void {
        $sqlPath = __DIR__ . '/../database/migration_v2.sql';
        if (file_exists($sqlPath)) {
            $sql = file_get_contents($sqlPath);
            self::$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
            self::$pdo->exec($sql);
            self::$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        }
    }

    public static function logAudit(?int $userId, string $action, string $details = ''): void {
        try {
            $pdo = self::getConnection();
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
            $stmt->execute([$userId, $action, $details, $ip]);
        } catch (Exception $e) {
            // Ignore logging error
        }
    }
}
