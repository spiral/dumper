<?php

declare(strict_types=1);

namespace Spiral\Debug\Tests\Unit;

use Spiral\Debug\HtmlDumper;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\HtmlDumper as BaseHtmlDumper;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
#[Covers(HtmlDumper::class)]
final class HtmlDumperTest
{
    public function extendsSymfonyHtmlDumper(): void
    {
        Assert::instanceOf(new HtmlDumper(), BaseHtmlDumper::class);
    }

    public function returnsDumpAsString(): void
    {
        $dumper = new HtmlDumper();

        $dump = $dumper->dump((new VarCloner())->cloneVar('spiral-value'), true);

        Assert::string($dump)
            ->contains('sf-dump')
            ->contains('spiral-value');
    }

    public function writesToGivenOutputAndReturnsNull(): void
    {
        $dumper = new HtmlDumper();
        $stream = \fopen('php://memory', 'w+b');

        $result = $dumper->dump((new VarCloner())->cloneVar(42), $stream);

        \rewind($stream);
        Assert::null($result);
        Assert::string(\stream_get_contents($stream))
            ->contains('Sfdump = window.Sfdump')
            ->contains('42');
    }

    /**
     * Each dump of a long-lived worker may land in a different HTTP response, so the script and
     * styles are repeated for every dump into the same output.
     */
    #[DataSet([HtmlDumper::class, 2], 'spiral dumper')]
    #[DataSet([BaseHtmlDumper::class, 1], 'symfony dumper')]
    public function repeatsHeaderForEveryDumpIntoSameOutput(string $class, int $headers): void
    {
        $output = '';
        $dumper = new $class(static function (string $line) use (&$output): void {
            $output .= $line . "\n";
        });
        $cloner = new VarCloner();

        $dumper->dump($cloner->cloneVar('first'));
        $dumper->dump($cloner->cloneVar('second'));

        Assert::same(\substr_count($output, 'Sfdump = window.Sfdump'), $headers);
        Assert::string($output)->contains('second');
    }
}
