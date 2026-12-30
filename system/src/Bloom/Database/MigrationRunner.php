<?php

declare(strict_types=1);

namespace Mobicms\Bloom\Database;

use PDO;
use RuntimeException;

final class MigrationRunner
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function migrate(): void
    {
        $lock = $this->pdo->query("SELECT GET_LOCK(CONCAT('bloom:', SHA1(DATABASE())), 10)");
        if ($lock === false || (string) $lock->fetchColumn() !== '1') {
            throw new RuntimeException('Cannot acquire migration lock.');
        }

        try {
            $this->execute('CREATE TABLE IF NOT EXISTS bloom__migrations (migration_id VARCHAR(100) PRIMARY KEY, checksum CHAR(64) NOT NULL, executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            $migrations = [
                '001_session' => 'CREATE TABLE IF NOT EXISTS system__session (session_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, modified BIGINT UNSIGNED NOT NULL, data MEDIUMBLOB NOT NULL, INDEX (modified)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
                '002_settings' => 'CREATE TABLE IF NOT EXISTS bloom__settings (setting_key VARCHAR(191) PRIMARY KEY, setting_value MEDIUMTEXT NOT NULL, value_type VARCHAR(20) NOT NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
            ];

            foreach ($migrations as $id => $sql) {
                $checksum = hash('sha256', $sql);
                $query = $this->pdo->prepare('SELECT checksum FROM bloom__migrations WHERE migration_id = ?');
                if ($query === false || !$query->execute([$id])) {
                    throw new RuntimeException('Cannot read migration history.');
                }

                $existing = $query->fetchColumn();
                if ($existing !== false) {
                    if ($existing !== $checksum) {
                        throw new RuntimeException('Migration checksum mismatch: ' . $id);
                    }

                    continue;
                }

                $this->execute($sql);
                $insert = $this->pdo->prepare('INSERT INTO bloom__migrations (migration_id, checksum) VALUES (?, ?)');
                if ($insert === false || !$insert->execute([$id, $checksum])) {
                    throw new RuntimeException('Cannot record migration.');
                }
            }
        } finally {
            $this->pdo->query("SELECT RELEASE_LOCK(CONCAT('bloom:', SHA1(DATABASE())))");
        }
    }

    private function execute(string $sql): void
    {
        if ($this->pdo->exec($sql) === false) {
            throw new RuntimeException('Migration SQL failed.');
        }
    }
}
