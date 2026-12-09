<?php

declare(strict_types=1);

namespace Spiral\Debug\Tests\Unit;

use Spiral\Debug\Exception\DumpException;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Expect;
use Testo\Test;

use function rr\dd;

#[Test]
#[Covers('rr\\dd')]
final class FunctionsTest
{
    public function ddThrowsDumpExceptionWithServerErrorCode(): void
    {
        Expect::exception(DumpException::class)->withCode(500);

        dd('value');
    }

    public function ddWithoutArgumentsThrowsEmptyDump(): void
    {
        $exception = self::catchDump(static fn() => dd());

        Assert::same((string) $exception, '');
    }

    public function ddDumpsValueAsHtml(): void
    {
        $exception = self::catchDump(static fn() => dd('spiral-value'));

        Assert::string((string) $exception)
            ->contains('sf-dump')
            ->contains('spiral-value');
    }

    public function ddDumpsEveryArgumentInOrder(): void
    {
        $exception = self::catchDump(static fn() => dd('first-value', ['second-key' => 'second-value'], 12345));

        $output = (string) $exception;
        Assert::string($output)
            ->contains('first-value')
            ->contains('second-key')
            ->contains('second-value')
            ->contains('12345');
        Assert::true(\strpos($output, 'first-value') < \strpos($output, 'second-value'));
        Assert::true(\strpos($output, 'second-value') < \strpos($output, '12345'));
    }

    private static function catchDump(\Closure $call): DumpException
    {
        try {
            $call();
        } catch (DumpException $e) {
            return $e;
        }

        Assert::fail('rr\dd() did not throw ' . DumpException::class);
    }
}
