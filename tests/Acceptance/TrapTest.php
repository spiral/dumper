<?php

declare(strict_types=1);

namespace Spiral\Debug\Tests\Acceptance;

use Spiral\Debug\Tests\Acceptance\Support\Sandbox;
use Testo\Assert;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

/**
 * `trap()` next to the bootloader's handler, against a local listener standing in for a Buggregator server.
 */
#[Test]
final class TrapTest
{
    private Sandbox $sandbox;

    #[BeforeTest]
    public function createSandbox(): void
    {
        $this->sandbox = new Sandbox();
    }

    #[AfterTest]
    public function removeSandbox(): void
    {
        $this->sandbox->remove();
    }

    public function sendsDumpToServerInsteadOfStderr(): void
    {
        $listener = \stream_socket_server('tcp://127.0.0.1:0', $errno, $error)
            ?: throw new \RuntimeException("Cannot listen: $error");
        $address = (string) \stream_socket_get_name($listener, false);

        try {
            $process = $this->sandbox->start(
                [Sandbox::fixture('trap.php')],
                ['VAR_DUMPER_SERVER' => $address],
            );

            $connection = \stream_socket_accept($listener, 10);
            $payload = '';
            if ($connection !== false) {
                \stream_set_timeout($connection, 10);
                $payload = (string) \stream_get_contents($connection);
                \fclose($connection);
            }

            $result = $process->wait();
        } finally {
            \fclose($listener);
        }

        $output = "STDOUT:\n{$result->stdout}\nSTDERR:\n{$result->stderr}";
        Assert::same($result->exitCode, 0, $output);
        Assert::string($result->stderr)->notContains('trap-value');
        Assert::string($this->decode($payload))->contains('trap-value', $output);
    }

    /**
     * Symfony's dump server protocol: one base64-encoded serialized message per line.
     */
    private function decode(string $payload): string
    {
        $messages = '';
        foreach (\explode("\n", \trim($payload)) as $line) {
            $messages .= (string) \base64_decode($line, true);
        }

        return $messages;
    }
}
