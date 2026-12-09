<?php

declare(strict_types=1);

namespace Spiral\Debug\Tests\Acceptance;

use Spiral\Debug\Tests\Acceptance\Support\Process;
use Spiral\Debug\Tests\Acceptance\Support\Sandbox;
use Testo\Assert;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

/**
 * `DumperMiddleware` wired into a front controller served by the PHP built-in web server.
 */
#[Test]
final class HttpDumpTest
{
    private Sandbox $sandbox;
    private Process $server;
    private int $port;

    #[BeforeTest]
    public function startServer(): void
    {
        $this->sandbox = new Sandbox();
        $this->port = Sandbox::freePort();
        // Without an output buffer the built-in server leaves STDERR undefined, the case the bootloader defines it for.
        $this->server = $this->sandbox->start([
            '-d', 'output_buffering=0',
            '-S', "127.0.0.1:{$this->port}",
            Sandbox::fixture('http-router.php'),
        ]);

        $deadline = \microtime(true) + 10;
        while (\microtime(true) < $deadline) {
            $socket = @\fsockopen('127.0.0.1', $this->port, $errno, $error, 0.2);
            if ($socket !== false) {
                \fclose($socket);
                return;
            }

            \usleep(50_000);
        }

        $log = $this->server->stop();
        throw new \RuntimeException("The built-in server did not start:\n{$log->stdout}{$log->stderr}");
    }

    #[AfterTest]
    public function stopServer(): void
    {
        $this->server->stop();
        $this->sandbox->remove();
    }

    public function rendersDumpAsHtmlErrorPage(): void
    {
        [$status, $headers, $body] = $this->get('/dump');

        Assert::same($status, 500);
        Assert::string($headers['content-type'] ?? '')->contains('text/html');
        Assert::string($body)
            ->contains('sf-dump')
            ->contains('http-value');
    }

    public function passesRegularResponseThrough(): void
    {
        [$status, , $body] = $this->get('/');

        Assert::same($status, 200);
        Assert::same($body, 'handler-response');
    }

    public function dumpsToServerConsoleWithoutOutputBuffer(): void
    {
        [$status, , $body] = $this->get('/console');
        $log = $this->server->stop();

        Assert::same($status, 200);
        Assert::string($body)->notContains('console-value');
        Assert::string($log->stderr)->contains('console-value');
    }

    /**
     * @return array{int, array<lowercase-string, string>, string}
     */
    private function get(string $path): array
    {
        $socket = \fsockopen('127.0.0.1', $this->port, $errno, $error, 5)
            ?: throw new \RuntimeException("Cannot connect to the built-in server: $error");
        \stream_set_timeout($socket, 10);

        // HTTP/1.0 keeps the body unchunked and makes the server close the connection after it.
        \fwrite($socket, "GET $path HTTP/1.0\r\nHost: 127.0.0.1:{$this->port}\r\n\r\n");
        $raw = (string) \stream_get_contents($socket);
        \fclose($socket);

        [$head, $body] = \explode("\r\n\r\n", $raw, 2) + ['', ''];
        $lines = \explode("\r\n", $head);
        \preg_match('#^HTTP/\S+ (\d{3})#', \array_shift($lines), $match)
            or throw new \RuntimeException("Malformed response:\n$raw");

        $headers = [];
        foreach ($lines as $line) {
            [$name, $value] = \explode(':', $line, 2) + ['', ''];
            $headers[\strtolower(\trim($name))] = \trim($value);
        }

        return [(int) $match[1], $headers, $body];
    }
}
