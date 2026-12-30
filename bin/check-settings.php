<?php

declare(strict_types=1);

use Mobicms\Bloom\Database\SettingsRepository;
use Psr\Container\ContainerInterface;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__) . '/vendor/autoload.php';
/** @var ContainerInterface $container */
$container = require dirname(__DIR__) . '/config/container.php';
/** @var PDO $pdo */
$pdo = $container->get(PDO::class);
$settings = new SettingsRepository($pdo);
$values = ['text', 42, 1.0, false, ['enabled' => true], null];
$pdo->beginTransaction();
try {
    foreach ($values as $value) {
        $settings->set('ci.roundtrip', $value);
        if ($settings->get('ci.roundtrip') !== $value) {
            throw new RuntimeException('Settings roundtrip failed.');
        }
    }
} finally {
    $pdo->rollBack();
}
