<?php

declare(strict_types=1);

use HttpSoft\Basis\Application;
use Mobicms\Bloom\Handler\HealthHandler;
use Mobicms\DemoApp\Handler\HomePageHandler;

return function (Application $app): void {
    $app->get('home', '/', HealthHandler::class);
    $app->get('health', '/health', HealthHandler::class);

    if (getenv('BLOOM_ENABLE_DEMO') === '1') {
        $app->get('demo', '/demo', HomePageHandler::class);
    }
};
