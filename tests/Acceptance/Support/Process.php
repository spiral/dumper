<?php

declare(strict_types=1);

namespace Spiral\Debug\Tests\Acceptance\Support;

final class Process
{
    private ?Result $result = null;

    /**
     * @param resource $process
     */
    public function __construct(
        private $process,
        private readonly string $stdoutFile,
        private readonly string $stderrFile,
    ) {}

    public function wait(): Result
    {
        return $this->result ??= new Result(
            \proc_close($this->process),
            (string) \file_get_contents($this->stdoutFile),
            (string) \file_get_contents($this->stderrFile),
        );
    }

    public function stop(): Result
    {
        $this->result === null and \proc_terminate($this->process);

        return $this->wait();
    }
}
