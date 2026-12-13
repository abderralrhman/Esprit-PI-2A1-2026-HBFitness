<?php
declare(strict_types=1);

/**
 * config/database.php
 * Centralized Singleton PDO Database Connection (Unified 7-Module Schema)
 */

if (!defined('BASE_URL')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT'])
        ? str_replace('\\', '/', (string)(realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']))
        : '';
    $appDir = str_replace('\\', '/', dirname(__DIR__));
    $base   = '/HBfitess';
    if ($docRoot !== '' && stripos($appDir, rtrim($docRoot, '/')) === 0) {
        $base = substr($appDir, strlen(rtrim($docRoot, '/')));
    }
    define('BASE_URL', rtrim($base, '/'));
}

class Database
{
    public const REQUIRED_SCHEMA_VERSION = '2026_12_13_0001_unified_canonical_schema';

    private static ?PDO $pdo = null;
    private static ?string $activeDatabase = null;

    private function __construct() {}
    private function __clone() {}

    /**
     * Returns the single shared PDO connection (Singleton pattern) for all modules.
     * Verifies canonical schema compatibility via `schema_migrations` without running DDL.
     */
    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            $host     = getenv('HBFITESS_DB_HOST') ?: 'localhost';
            $port     = getenv('HBFITESS_DB_PORT') ?: '';
            $dbname   = getenv('HBFITESS_DB_NAME') ?: 'hbfitess_unified_dev';
            $username = getenv('HBFITESS_DB_USER') ?: 'root';
            $password = getenv('HBFITESS_DB_PASS') !== false ? (string)getenv('HBFITESS_DB_PASS') : '';

            $dsn = $port !== ''
                ? "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4"
                : "mysql:host={$host};dbname={$dbname};charset=utf8mb4";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                $pdo = new PDO($dsn, $username, $password, $options);
            } catch (PDOException $e) {
                self::failSafeDatabaseError($e, 'connect');
            }

            try {
                $stmt = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = :ver LIMIT 1');
                $stmt->execute(['ver' => self::REQUIRED_SCHEMA_VERSION]);
                $installed = $stmt->fetchColumn();
                if ($installed === false) {
                    error_log(sprintf(
                        '[HBfitess DB Schema Mismatch] Required version %s not found in database %s.',
                        self::REQUIRED_SCHEMA_VERSION,
                        $dbname
                    ));
                    self::abortWithSafeMessage(
                        503,
                        'Database schema version is incompatible. Please install or migrate hbfitess.sql.'
                    );
                }
                $coreTables = ['users', 'roles', 'user_statuses', 'articles', 'listing', 'events', 'recipes', 'workout_plans', 'training_session'];
                $inList = implode("','", $coreTables);
                $present = (int)$pdo->query(
                    "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('{$inList}')"
                )->fetchColumn();
                if ($present !== count($coreTables)) {
                    error_log(sprintf(
                        '[HBfitess DB Incomplete Schema] Found %d/%d core tables in database %s.',
                        $present,
                        count($coreTables),
                        $dbname
                    ));
                    self::abortWithSafeMessage(
                        503,
                        'Database schema is incomplete. Please import the canonical hbfitess.sql file.'
                    );
                }
            } catch (PDOException $e) {
                self::failSafeDatabaseError($e, 'schema');
            }

            self::$pdo = $pdo;
            self::$activeDatabase = $dbname;
        }

        return self::$pdo;
    }

    /** Alias matching English workshop naming */
    public static function getConnection(): PDO
    {
        return self::getConnexion();
    }

    /** Returns the active connected database name. */
    public static function getDatabaseName(): string
    {
        if (self::$activeDatabase === null) {
            self::getConnexion();
        }
        return (string)self::$activeDatabase;
    }

    /**
     * @deprecated Schema is installed canonically via hbfitess.sql; no per-request DDL.
     */
    public static function ensureWorkoutTables(PDO $pdo): void
    {
        // Intentionally no-op: workout_plans and exercises are created by canonical hbfitess.sql.
    }

    private static function failSafeDatabaseError(PDOException $e, string $stage): never
    {
        $errno = (int)($e->errorInfo[1] ?? 0);
        error_log(sprintf('[HBfitess DB %s Error %d] %s', ucfirst($stage), $errno, $e->getMessage()));

        $message = match ($errno) {
            1049 => 'Configured database does not exist. Create the target database and import hbfitess.sql.',
            2002, 2006 => 'Database server is currently unavailable. Please verify that MySQL/MariaDB is running.',
            1045 => 'Database authentication failed. Please check the server database configuration.',
            1044, 1142 => 'Database account lacks required permissions for this operation.',
            1146 => 'Database schema is not installed. Please import the canonical hbfitess.sql file.',
            default => 'Database service is temporarily unavailable. Please try again later.',
        };

        self::abortWithSafeMessage(503, $message);
    }

    private static function abortWithSafeMessage(int $statusCode, string $message): never
    {
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $message . PHP_EOL);
            exit(1);
        }

        $translated = function_exists('tr') ? tr($message) : $message;
        http_response_code($statusCode);
        if (!headers_sent()) {
            header('Content-Type: text/plain; charset=utf-8');
        }
        exit($translated);
    }
}
