<?php

declare(strict_types=1);

use Mobicms\Bloom\Database\MigrationRunner;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

chdir(dirname(__DIR__));
require 'vendor/autoload.php';
$container = require 'config/container.php';
/** @var PDO $pdo */
$pdo = $container->get(PDO::class);
(new MigrationRunner($pdo))->migrate();
echo "Bloom migrations complete\n";
