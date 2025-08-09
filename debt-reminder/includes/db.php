<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

final class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $dbPath = env('DB_DATABASE', $GLOBALS['APP_DATA_PATH'] . '/app.sqlite') ?? ($GLOBALS['APP_DATA_PATH'] . '/app.sqlite');
        $dsn = 'sqlite:' . $dbPath;

        $pdo = new PDO($dsn);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        self::$pdo = $pdo;

        self::runMigrations($pdo);

        return self::$pdo;
    }

    private static function runMigrations(PDO $pdo): void
    {
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (id INTEGER PRIMARY KEY, name TEXT UNIQUE, applied_at TEXT)');

        $migrationsFile = __DIR__ . '/migrations.sql';
        if (!file_exists($migrationsFile)) {
            return;
        }
        $sql = file_get_contents($migrationsFile);
        if ($sql === false) {
            return;
        }
        // Split on double semicolons or special marker to support multiple statements reliably
        $statements = array_filter(array_map('trim', preg_split('/;\s*\n/', $sql)));

        $pdo->beginTransaction();
        try {
            foreach ($statements as $stmt) {
                if ($stmt === '' || str_starts_with($stmt, '--')) {
                    continue;
                }
                $pdo->exec($stmt . ';');
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Migration error: ' . $e->getMessage());
        }

        // Seed default admin user if none exists
        $exists = (int)$pdo->query('SELECT COUNT(*) AS c FROM users')->fetchColumn();
        if ($exists === 0) {
            $username = env('ADMIN_USERNAME', 'admin') ?? 'admin';
            $password = env('ADMIN_PASSWORD', 'admin123') ?? 'admin123';
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, created_at) VALUES (:u, :p, :t)');
            $stmt->execute([':u' => $username, ':p' => $hash, ':t' => date('c')]);
        }
    }
}