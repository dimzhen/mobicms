<?php

declare(strict_types=1);

use Mobicms\Bloom\Database\MigrationRunner;
use Mobicms\Bloom\Database\SchemaInspector;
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
$original = $pdo->query("SELECT checksum FROM bloom__migrations WHERE migration_id = '001_session'");
if ($original === false || !is_string($checksum = $original->fetchColumn())) {
    throw new RuntimeException('Missing migration checksum.');
}
try {
    $pdo->exec("UPDATE bloom__migrations SET checksum = REPEAT('0', 64) WHERE migration_id = '001_session'");
    if ((new SchemaInspector($pdo))->isReady()) {
        throw new RuntimeException('Tampered schema was reported ready.');
    }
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
    $restore = $pdo->prepare("UPDATE bloom__migrations SET checksum = ? WHERE migration_id = '001_session'");
    if ($restore === false || !$restore->execute([$checksum])) {
        throw new RuntimeException('Cannot restore test checksum.');
    }
}

$runner->migrate();
if (!(new SchemaInspector($pdo))->isReady()) {
    throw new RuntimeException('Restored schema was not ready.');
}
$other = new PDO('mysql:host=127.0.0.1;port=3306;dbname=mobicms', 'mobicms', (string) getenv('BLOOM_DB_PASSWORD'));
$lock = $other->query("SELECT GET_LOCK(CONCAT('bloom:', SHA1(DATABASE())), 0)");
if ($lock === false || (string) $lock->fetchColumn() !== '1') {
    throw new RuntimeException('Cannot acquire test lock.');
}
try {
    $rejected = false;
    try {
        $runner->migrate();
    } catch (RuntimeException $exception) {
        $rejected = str_contains($exception->getMessage(), 'Cannot acquire migration lock');
    }
    if (!$rejected) {
        throw new RuntimeException('Concurrent migration was not rejected.');
    }
} finally {
    $other->query("SELECT RELEASE_LOCK(CONCAT('bloom:', SHA1(DATABASE())))");
}
$runner->migrate();
