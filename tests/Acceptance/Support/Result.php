<?php

declare(strict_types=1);

namespace Spiral\Debug\Tests\Acceptance\Support;

final class Result
{
    public function __construct(
        public readonly int $exitCode,
        public readonly string $stdout,
        public readonly string $stderr,
    ) {}
}
