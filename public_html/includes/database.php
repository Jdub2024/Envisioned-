<?php
declare(strict_types=1);

namespace DigitalEnvisioned\Licensing;

use PDO;
use PDOException;
use RuntimeException;

/**
 * High-Performance SQLite PDO Database Connection Factory
 * Designed for PHP 8.3 with WAL mode concurrency optimization.
 */
class Database
{
    private static ?PDO $pdo = null;
    private string $dbPath;

    public function __construct(?string $dbPath = null)
    {
        if ($dbPath === null) {
            $dbPath = __DIR__ . '/../db/operator_framework.sqlite';
        }
        $this->dbPath = $dbPath;
    }

    /**
     * Get or create a thread-safe PDO instance with strict pragmas
     */
    public function getConnection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $dbDir = dirname($this->dbPath);
        if (!is_dir($dbDir)) {
            if (!mkdir($dbDir, 0755, true) && !is_dir($dbDir)) {
                throw new RuntimeException("Failed to create database directory: {$dbDir}");
            }
        }

        $isNewDatabase = !file_exists($this->dbPath);

        try {
            $dsn = 'sqlite:' . $this->dbPath;
            $pdo = new PDO($dsn, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);

            // Execute concurrency & strict constraint Pragmas
            $pdo->exec('PRAGMA journal_mode = WAL;');
            $pdo->exec('PRAGMA synchronous = NORMAL;');
            $pdo->exec('PRAGMA foreign_keys = ON;');
            $pdo->exec('PRAGMA busy_timeout = 5000;');

            self::$pdo = $pdo;

            // Auto-bootstrap schema if database is newly initialized or run migrations
            if ($isNewDatabase) {
                $this->bootstrapSchema();
            } else {
                $this->ensureSchemaUpToDate();
            }

            return self::$pdo;
        } catch (PDOException $e) {
            throw new RuntimeException("Database connection failed: " . $e->getMessage(), (int)$e->getCode(), $e);
        }
    }

    /**
     * Run initial SQL schema setup script
     */
    public function bootstrapSchema(): void
    {
        $schemaPath = __DIR__ . '/../db/schema.sql';
        if (!file_exists($schemaPath)) {
            throw new RuntimeException("Schema file not found at: {$schemaPath}");
        }

        $sql = file_get_contents($schemaPath);
        if ($sql === false) {
            throw new RuntimeException("Failed to read schema file: {$schemaPath}");
        }

        $pdo = $this->getConnection();
        $pdo->exec($sql);
    }

    /**
     * Ensure existing tables have tenant_id and usage_count columns
     */
    public function ensureSchemaUpToDate(): void
    {
        $pdo = self::$pdo;
        if (!$pdo) return;

        // Check licenses usage_count
        try {
            $cols = $pdo->query("PRAGMA table_info(licenses)")->fetchAll();
            $colNames = array_column($cols, 'name');
            if (!in_array('usage_count', $colNames, true)) {
                $pdo->exec("ALTER TABLE licenses ADD COLUMN usage_count INTEGER NOT NULL DEFAULT 0");
            }
        } catch (\Throwable $e) {}

        // Check license_activations tenant_id
        try {
            $cols = $pdo->query("PRAGMA table_info(license_activations)")->fetchAll();
            $colNames = array_column($cols, 'name');
            if (!in_array('tenant_id', $colNames, true)) {
                $pdo->exec("ALTER TABLE license_activations ADD COLUMN tenant_id TEXT");
            }
        } catch (\Throwable $e) {}

        // Check webhook_logs tenant_id
        try {
            $cols = $pdo->query("PRAGMA table_info(webhook_logs)")->fetchAll();
            $colNames = array_column($cols, 'name');
            if (!in_array('tenant_id', $colNames, true)) {
                $pdo->exec("ALTER TABLE webhook_logs ADD COLUMN tenant_id TEXT");
            }
        } catch (\Throwable $e) {}

        // Check audit_trail tenant_id
        try {
            $cols = $pdo->query("PRAGMA table_info(audit_trail)")->fetchAll();
            $colNames = array_column($cols, 'name');
            if (!in_array('tenant_id', $colNames, true)) {
                $pdo->exec("ALTER TABLE audit_trail ADD COLUMN tenant_id TEXT");
            }
        } catch (\Throwable $e) {}
    }

    /**
     * Helper to reset static connection instance (useful in testing)
     */
    public static function resetConnection(): void
    {
        self::$pdo = null;
    }

    /**
     * Execute transaction safely with automatic rollback
     *
     * @template T
     * @param callable(PDO): T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        $pdo = $this->getConnection();
        $pdo->beginTransaction();

        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Inspect database health & pragma settings
     *
     * @return array<string, mixed>
     */
    public function getHealthStatus(): array
    {
        $pdo = $this->getConnection();

        $journalMode = $pdo->query('PRAGMA journal_mode;')->fetchColumn();
        $synchronous = $pdo->query('PRAGMA synchronous;')->fetchColumn();
        $foreignKeys = $pdo->query('PRAGMA foreign_keys;')->fetchColumn();
        $busyTimeout = $pdo->query('PRAGMA busy_timeout;')->fetchColumn();

        return [
            'status'         => 'OK',
            'driver'         => 'sqlite3',
            'db_path'        => realpath($this->dbPath) ?: $this->dbPath,
            'file_size'      => file_exists($this->dbPath) ? filesize($this->dbPath) : 0,
            'pragmas' => [
                'journal_mode' => $journalMode,
                'synchronous'  => $synchronous,
                'foreign_keys' => (bool)$foreignKeys,
                'busy_timeout' => $busyTimeout,
            ],
            'tables' => [
                'tenants'            => (int)$pdo->query('SELECT COUNT(*) FROM tenants')->fetchColumn(),
                'licenses'           => (int)$pdo->query('SELECT COUNT(*) FROM licenses')->fetchColumn(),
                'license_activations'=> (int)$pdo->query('SELECT COUNT(*) FROM license_activations')->fetchColumn(),
                'webhook_logs'       => (int)$pdo->query('SELECT COUNT(*) FROM webhook_logs')->fetchColumn(),
                'audit_trail'        => (int)$pdo->query('SELECT COUNT(*) FROM audit_trail')->fetchColumn(),
            ]
        ];
    }
}
