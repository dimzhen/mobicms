<?php

declare(strict_types=1);

namespace Mobicms\Bloom\Handler;

use HttpSoft\Response\HtmlResponse;
use Mobicms\Bloom\Database\SchemaInspector;
use PDO;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

final class ReadinessHandler implements RequestHandlerInterface
{
    public function __construct(private readonly ContainerInterface $container)
    {
    }

    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            /** @var PDO $pdo */
            $pdo = $this->container->get(PDO::class);
            $schema = new SchemaInspector($pdo);
            if (!$schema->isReady() || $schema->version() < 2) {
                return new HtmlResponse('Database unavailable', 503);
            }
        } catch (Throwable) {
            return new HtmlResponse('Database unavailable', 503);
        }

        return new HtmlResponse('Database OK');
    }
}
