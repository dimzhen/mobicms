<?php

declare(strict_types=1);

use Mobicms\Bloom\Database\MigrationRunner;
use Psr\Container\ContainerInterface;

if (PHP_SAPI !== 'cli' || getenv('BLOOM_CI_TEST') !== '1') {
    exit(1);
}

require dirname(__DIR__) . '/vendor/autoload.php';
/** @var ContainerInterface $container */
$container = require dirname(__DIR__) . '/config/container.php';
/** @var PDO $pdo */
$pdo = $container->get(PDO::class);
$runner = new MigrationRunner($pdo);
$pdo->beginTransaction();
try {
    $pdo->exec("UPDATE bloom__migrations SET checksum = REPEAT('0', 64) WHERE migration_id = '001_session'");
    $rejected = false;
    try {
        $runner->migrate();
    } catch (RuntimeException $exception) {
        $rejected = str_contains($exception->getMessage(), 'checksum mismatch');
    }
    if (!$rejected) {
        throw new RuntimeException('Checksum tampering was not rejected.');
    }
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}
