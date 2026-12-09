<?php

declare(strict_types=1);

namespace Spiral\Debug\Tests\Unit\Middleware;

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spiral\Debug\Exception\DumpException;
use Spiral\Debug\Middleware\DumperMiddleware;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(DumperMiddleware::class)]
final class DumperMiddlewareTest
{
    public function passesHandlerResponseThrough(): void
    {
        $response = new Response(201, [], 'created');
        $middleware = new DumperMiddleware(new Psr17Factory());

        $result = $middleware->process(self::request(), self::handler(static fn() => $response));

        Assert::same($result, $response);
    }

    public function passesRequestToHandler(): void
    {
        $request = self::request();
        $received = null;
        $middleware = new DumperMiddleware(new Psr17Factory());

        $middleware->process($request, self::handler(static function (ServerRequestInterface $r) use (&$received) {
            $received = $r;
            return new Response();
        }));

        Assert::same($received, $request);
    }

    public function rendersDumpExceptionAsHtmlResponse(): void
    {
        $exception = new DumpException();
        $exception->addDump('<pre>first</pre>');
        $exception->addDump('<pre>second</pre>');
        $middleware = new DumperMiddleware(new Psr17Factory());

        $response = $middleware->process(self::request(), self::handler(static fn() => throw $exception));

        Assert::same($response->getStatusCode(), 500);
        Assert::same($response->getHeaderLine('Content-Type'), 'text/html; charset=utf-8');
        Assert::same((string) $response->getBody(), '<pre>first</pre>' . \PHP_EOL . '<pre>second</pre>');
    }

    public function usesExceptionCodeAsStatus(): void
    {
        $middleware = new DumperMiddleware(new Psr17Factory());

        $response = $middleware->process(
            self::request(),
            self::handler(static fn() => throw new DumpException('', 418)),
        );

        Assert::same($response->getStatusCode(), 418);
    }

    public function rendersResponseOfRrDd(): void
    {
        $middleware = new DumperMiddleware(new Psr17Factory());

        $response = $middleware->process(self::request(), self::handler(static fn() => \rr\dd('spiral-value')));

        Assert::same($response->getStatusCode(), 500);
        Assert::string((string) $response->getBody())->contains('spiral-value');
    }

    public function rethrowsOtherExceptions(): void
    {
        $middleware = new DumperMiddleware(new Psr17Factory());

        Expect::exception(\RuntimeException::class)->withMessage('Not a dump');

        $middleware->process(
            self::request(),
            self::handler(static fn() => throw new \RuntimeException('Not a dump')),
        );
    }

    private static function request(): ServerRequestInterface
    {
        return new ServerRequest('GET', '/');
    }

    /**
     * @param \Closure(ServerRequestInterface): ResponseInterface $handle
     */
    private static function handler(\Closure $handle): RequestHandlerInterface
    {
        return new class($handle) implements RequestHandlerInterface {
            public function __construct(
                private readonly \Closure $handle,
            ) {}

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return ($this->handle)($request);
            }
        };
    }
}
