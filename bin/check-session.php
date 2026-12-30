<?php

declare(strict_types=1);

use HttpSoft\Cookie\CookieManager;
use HttpSoft\Message\ServerRequest;
use HttpSoft\Response\HtmlResponse;
use Mobicms\System\Session\SessionHandler;
use Psr\Container\ContainerInterface;

if (PHP_SAPI !== 'cli' || getenv('BLOOM_CI_TEST') !== '1') {
    exit(1);
}

require dirname(__DIR__) . '/vendor/autoload.php';
/** @var ContainerInterface $container */
$container = require dirname(__DIR__) . '/config/container.php';
/** @var PDO $pdo */
$pdo = $container->get(PDO::class);
$id = bin2hex(random_bytes(16));
$request = (new ServerRequest())->withCookieParams(['SESSID' => $id]);
$pdo->beginTransaction();
try {
    $session = new SessionHandler($pdo, new CookieManager());
    $session->startSession($request);
    $session->set('bloom_test', 'persisted');
    $session->persistSession(new HtmlResponse('test'));

    $reader = new SessionHandler($pdo, new CookieManager());
    $reader->startSession($request);
    if ($reader->get('bloom_test') !== 'persisted') {
        throw new RuntimeException('Session persistence failed.');
    }

    $expire = $pdo->prepare('UPDATE system__session SET modified = 0 WHERE session_id = ?');
    if ($expire === false || !$expire->execute([$id])) {
        throw new RuntimeException('Cannot expire test session.');
    }

    $expired = new SessionHandler($pdo, new CookieManager());
    $expired->startSession($request);
    if ($expired->has('bloom_test')) {
        throw new RuntimeException('Expired session was restored.');
    }

    $expired->garbageCollector();
    $check = $pdo->prepare('SELECT COUNT(*) FROM system__session WHERE session_id = ?');
    if ($check === false || !$check->execute([$id]) || (int) $check->fetchColumn() !== 0) {
        throw new RuntimeException('Session garbage collection failed.');
    }
} finally {
    $pdo->rollBack();
}
