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

        return $this->hasPhysicalSchema();
    }
    private function hasPhysicalSchema(): bool
    {
        $expected = [
            'bloom__migrations' => ['migration_id' => 'varchar', 'checksum' => 'char', 'executed_at' => 'timestamp'],
            'system__session' => ['session_id' => 'char', 'modified' => 'bigint', 'data' => 'mediumblob'],
            'bloom__settings' => ['setting_key' => 'varchar', 'setting_value' => 'mediumtext', 'value_type' => 'varchar', 'updated_at' => 'timestamp'],
        ];
        $columns = $this->pdo->prepare('SELECT DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND IS_NULLABLE = ?');
        $indexes = $this->pdo->prepare('SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? ORDER BY SEQ_IN_INDEX');
        if ($columns === false || $indexes === false) {
            return false;
        }

        foreach ($expected as $table => $fields) {
            foreach ($fields as $field => $type) {
                if (!$columns->execute([$table, $field, 'NO']) || $columns->fetchColumn() !== $type) {
                    return false;
                }
            }
            if (!$indexes->execute([$table, 'PRIMARY']) || $indexes->fetchAll(PDO::FETCH_COLUMN) !== [array_key_first($fields)]) {
                return false;
            }
        }

        $index = $this->pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'system__session' AND COLUMN_NAME = 'modified' AND SEQ_IN_INDEX = 1");

        return $index !== false && (int) $index->fetchColumn() > 0;
    }
}
