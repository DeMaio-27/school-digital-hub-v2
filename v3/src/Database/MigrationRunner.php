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

    public function migrate(string $directory): array
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                version VARCHAR(190) PRIMARY KEY,
                checksum CHAR(64) NOT NULL,
                applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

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

            $this->pdo->beginTransaction();
            try {
                foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
                    $this->pdo->exec($statement);
                }
                $insert = $this->pdo->prepare(
                    'INSERT INTO schema_migrations (version, checksum) VALUES (:version, :checksum)'
                );
                $insert->execute(['version' => $version, 'checksum' => $checksum]);
                $this->pdo->commit();
                $executed[] = $version;
            } catch (\Throwable $exception) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $exception;
            }
        }

        return $executed;
    }
}
