<?php

declare(strict_types=1);

namespace Mobicms\Bloom\Database;

use PDO;
use RuntimeException;

final class SettingsRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @param array<array-key, mixed>|string|int|float|bool|null $value */
    public function set(string $key, array|string|int|float|bool|null $value): void
    {
        if ($key === '' || strlen($key) > 191) {
            throw new RuntimeException('Invalid setting key.');
        }

        $json = json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
        $statement = $this->pdo->prepare('INSERT INTO bloom__settings (setting_key, setting_value, value_type) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = ?, value_type = ?');
        $type = gettype($value);
        if ($statement === false || !$statement->execute([$key, $json, $type, $json, $type])) {
            throw new RuntimeException('Cannot save setting.');
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $statement = $this->pdo->prepare('SELECT setting_value, value_type FROM bloom__settings WHERE setting_key = ?');
        if ($statement === false || !$statement->execute([$key])) {
            throw new RuntimeException('Cannot read setting.');
        }

        /** @var array{setting_value: string, value_type: string}|false $row */
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return $default;
        }

        /** @var mixed $value */
        $value = json_decode($row['setting_value'], true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($value) && !is_string($value) && !is_int($value) && !is_float($value) && !is_bool($value) && $value !== null) {
            throw new RuntimeException('Unsupported stored setting value.');
        }

        if (gettype($value) !== $row['value_type']) {
            throw new RuntimeException('Invalid stored setting type.');
        }

        return $value;
    }
}
