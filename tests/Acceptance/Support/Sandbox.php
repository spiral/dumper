<?php

declare(strict_types=1);

namespace Spiral\Debug\Tests\Acceptance\Support;

/**
 * A temporary working directory that runs the fixture scripts in real PHP subprocesses.
 *
 * Each subprocess gets the project autoloader through `auto_prepend_file`, so the fixtures read like
 * plain application scripts.
 */
final class Sandbox
{
    public const FIXTURES = __DIR__ . '/../Fixture';

    public readonly string $dir;

    public function __construct()
    {
        $this->dir = \sys_get_temp_dir() . \DIRECTORY_SEPARATOR . 'spiral-dumper-acceptance-' . \bin2hex(\random_bytes(6));
        \mkdir($this->dir, 0o777, true);
    }

    public static function fixture(string $name): string
    {
        return \realpath(self::FIXTURES . '/' . $name) ?: throw new \RuntimeException("Fixture not found: $name");
    }

    public static function freePort(): int
    {
        $socket = \stream_socket_server('tcp://127.0.0.1:0', $errno, $error)
            ?: throw new \RuntimeException("Cannot allocate a port: $error");
        $name = (string) \stream_socket_get_name($socket, false);
        \fclose($socket);

        return (int) \substr($name, \strrpos($name, ':') + 1);
    }

    /**
     * Runs PHP to completion.
     *
     * @param list<string> $args PHP CLI arguments after the interpreter options.
     * @param array<non-empty-string, string> $env Added to the cleaned parent environment.
     */
    public function php(array $args, array $env = []): Result
    {
        return $this->start($args, $env)->wait();
    }

    /**
     * Starts PHP without waiting for it.
     *
     * @param list<string> $args
     * @param array<non-empty-string, string> $env
     */
    public function start(array $args, array $env = []): Process
    {
        $id = \bin2hex(\random_bytes(4));
        $stdout = "{$this->dir}/stdout-$id.log";
        $stderr = "{$this->dir}/stderr-$id.log";

        // Output goes to files, not pipes: two pipes read one after another can deadlock once a buffer fills.
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', $stdout, 'w'],
            2 => ['file', $stderr, 'w'],
        ];

        $command = [
            \PHP_BINARY,
            '-d', 'auto_prepend_file=' . \dirname(__DIR__, 3) . '/vendor/autoload.php',
            ...$args,
        ];

        $process = \proc_open($command, $descriptors, $pipes, $this->dir, $this->environment($env));
        \is_resource($process) or throw new \RuntimeException('Failed to start PHP.');
        \fclose($pipes[0]);

        return new Process($process, $stdout, $stderr);
    }

    public function remove(): void
    {
        foreach (\glob($this->dir . '/*') ?: [] as $file) {
            @\unlink($file);
        }

        @\rmdir($this->dir);
    }

    /**
     * @param array<non-empty-string, string> $env
     * @return array<string, string>
     */
    private function environment(array $env): array
    {
        $base = \getenv();
        unset($base['VAR_DUMPER_FORMAT'], $base['VAR_DUMPER_SERVER']);

        // Xdebug in the subprocess may write connection warnings to STDERR, which the scenarios assert on.
        return ['XDEBUG_MODE' => 'off'] + $env + $base;
    }
}
