<?php

declare(strict_types=1);

namespace Mobicms\Bloom\Database;

use PDO;
use RuntimeException;

final class SchemaInspector
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function version(): int
    {
        $statement = $this->pdo->query('SELECT COUNT(*) FROM bloom__migrations');
        if ($statement === false) {
            throw new RuntimeException('Cannot inspect migration history.');
        }

        return (int) $statement->fetchColumn();
    }

    public function isReady(): bool
    {
        $queries = [
            'SELECT migration_id, checksum, executed_at FROM bloom__migrations LIMIT 0',
            'SELECT session_id, modified, data FROM system__session LIMIT 0',
            'SELECT setting_key, setting_value, value_type, updated_at FROM bloom__settings LIMIT 0',
        ];

        foreach ($queries as $sql) {
            if ($this->pdo->query($sql) === false) {
                return false;
            }
        }

        $statement = $this->pdo->prepare('SELECT checksum FROM bloom__migrations WHERE migration_id = ?');
        if ($statement === false) {
            return false;
        }

        foreach (MigrationRegistry::definitions() as $id => $sql) {
            if (!$statement->execute([$id]) || $statement->fetchColumn() !== hash('sha256', $sql)) {
                return false;
            }
        }

        return true;
    }
}
