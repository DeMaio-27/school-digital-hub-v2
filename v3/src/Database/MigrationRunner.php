<?php
declare(strict_types=1);

namespace App\Database;

use PDO;
use RuntimeException;

final class MigrationRunner
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<string> */
    public function migrate(string $directory): array
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                version VARCHAR(190) PRIMARY KEY,
                checksum CHAR(64) NOT NULL,
                applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        $lock = $this->pdo->query("SELECT GET_LOCK('school_digital_hub_migrations', 10)")
            ->fetchColumn();
        if ((int) $lock !== 1) {
            throw new RuntimeException('Unable to acquire the database migration lock.');
        }

        try {
            return $this->applyPendingMigrations($directory);
        } finally {
            $this->pdo->query("SELECT RELEASE_LOCK('school_digital_hub_migrations')");
        }
    }

    /** @return list<string> */
    private function applyPendingMigrations(string $directory): array
    {
        $applied = $this->pdo->query('SELECT version, checksum FROM schema_migrations')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
        $files = glob(rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        sort($files, SORT_STRING);
        $executed = [];

        foreach ($files as $file) {
            $version = basename($file);
            $sql = file_get_contents($file);
            if ($sql === false) {
                throw new RuntimeException("Unable to read migration: {$version}");
            }

            $checksum = hash('sha256', $sql);
            if (isset($applied[$version])) {
                if (!hash_equals((string) $applied[$version], $checksum)) {
                    throw new RuntimeException("Applied migration was modified: {$version}");
                }
                continue;
            }

            // MySQL DDL implicitly commits; migrations are serialized with a DB lock
            // and must be written to be safe to retry after partial execution.
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
                $this->executeIdempotently($statement);
            }

            $insert = $this->pdo->prepare(
                'INSERT INTO schema_migrations (version, checksum) VALUES (:version, :checksum)'
            );
            $insert->execute(['version' => $version, 'checksum' => $checksum]);
            $executed[] = $version;
        }

        return $executed;
    }

    private function executeIdempotently(string $statement): void
    {
        if (preg_match('/^ALTER TABLE users ADD COLUMN ([a-z_]+) (.+)$/is', $statement, $matches) === 1) {
            $check = $this->pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = :table AND column_name = :column'
            );
            $check->execute(['table' => 'users', 'column' => $matches[1]]);
            if ((int) $check->fetchColumn() > 0) {
                return;
            }
        }

        if (preg_match('/^CREATE TABLE (?!IF NOT EXISTS)/i', $statement) === 1) {
            $statement = preg_replace('/^CREATE TABLE /i', 'CREATE TABLE IF NOT EXISTS ', $statement, 1) ?? $statement;
        }

        $this->pdo->exec($statement);
    }
}
