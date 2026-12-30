<?php

declare(strict_types=1);

namespace Mobicms\Bloom\Database;

final class MigrationRegistry
{
    /** @return array<string, string> */
    public static function definitions(): array
    {
        return [
            '001_session' => 'CREATE TABLE IF NOT EXISTS system__session (session_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, modified BIGINT UNSIGNED NOT NULL, data MEDIUMBLOB NOT NULL, INDEX (modified)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
            '002_settings' => 'CREATE TABLE IF NOT EXISTS bloom__settings (setting_key VARCHAR(191) PRIMARY KEY, setting_value MEDIUMTEXT NOT NULL, value_type VARCHAR(20) NOT NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        ];
    }
}
