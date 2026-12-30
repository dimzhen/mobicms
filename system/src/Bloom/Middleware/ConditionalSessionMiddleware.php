<?php

declare(strict_types=1);

namespace Mobicms\Bloom\Middleware;

use Mobicms\System\Session\SessionMiddleware;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class ConditionalSessionMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly ContainerInterface $container)
    {
    }

    #[\Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request->getMethod() === 'GET' && in_array($request->getUri()->getPath(), ['/', '/health', '/ready'], true)) {
            return $handler->handle($request);
        }

        /** @var SessionMiddleware $session */
        $session = $this->container->get(SessionMiddleware::class);

        return $session->process($request, $handler);
    }
}
