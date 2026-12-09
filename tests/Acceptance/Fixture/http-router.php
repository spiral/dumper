<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spiral\Debug\Bootloader\DumperBootloader;
use Spiral\Debug\Middleware\DumperMiddleware;

require __DIR__ . '/../../../vendor/autoload.php';

if ($_SERVER['REQUEST_URI'] === '/console') {
    (new DumperBootloader())->init();
    dump(['acceptance' => 'console-value']);
    return;
}

$factory = new Psr17Factory();
$request = $factory->createServerRequest($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'], $_SERVER);

$handler = new class($factory) implements RequestHandlerInterface {
    public function __construct(
        private readonly Psr17Factory $factory,
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getUri()->getPath() === '/dump') {
            \rr\dd(['acceptance' => 'http-value']);
        }

        return $this->factory->createResponse(200)
            ->withHeader('Content-Type', 'text/plain')
            ->withBody($this->factory->createStream('handler-response'));
    }
};

$response = (new DumperMiddleware($factory))->process($request, $handler);

\http_response_code($response->getStatusCode());
foreach ($response->getHeaders() as $name => $values) {
    \header($name . ': ' . \implode(', ', $values));
}

echo $response->getBody();
