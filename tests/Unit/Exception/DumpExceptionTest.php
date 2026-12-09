<?php

declare(strict_types=1);

namespace Spiral\Debug\Tests\Unit\Exception;

use Spiral\Debug\Exception\DumpException;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

#[Test]
#[Covers(DumpException::class)]
final class DumpExceptionTest
{
    public function defaultsToEmptyMessageAndServerErrorCode(): void
    {
        $exception = new DumpException();

        Assert::same($exception->getMessage(), '');
        Assert::same($exception->getCode(), 500);
    }

    public function keepsGivenMessageAndCode(): void
    {
        $exception = new DumpException('Dumped', 418);

        Assert::same($exception->getMessage(), 'Dumped');
        Assert::same($exception->getCode(), 418);
    }

    public function castsToEmptyStringWithoutDumps(): void
    {
        $exception = new DumpException('Dumped');

        Assert::same((string) $exception, '');
    }

    public function castsToSingleDump(): void
    {
        $exception = new DumpException();

        $exception->addDump('<pre>first</pre>');

        Assert::same((string) $exception, '<pre>first</pre>');
    }

    public function joinsDumpsWithLineBreaksInOrder(): void
    {
        $exception = new DumpException();

        $exception->addDump('first');
        $exception->addDump('second');
        $exception->addDump('third');

        Assert::same((string) $exception, 'first' . \PHP_EOL . 'second' . \PHP_EOL . 'third');
    }
}
