<?php

declare(strict_types=1);

namespace Spiral\Debug\Tests\Unit\Bootloader;

use Spiral\Debug\Bootloader\DumperBootloader;
use Spiral\Debug\HtmlDumper;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;
use Symfony\Component\VarDumper\VarDumper;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

/**
 * The bootloader installs a process-wide VarDumper handler, so every test restores the handler
 * and the VAR_DUMPER_FORMAT server variable it found.
 */
#[Test]
#[Covers(DumperBootloader::class)]
#[Covers(HtmlDumper::class)]
final class DumperBootloaderTest
{
    private mixed $previousHandler = null;
    private bool $hadFormat = false;
    private mixed $previousFormat = null;

    #[BeforeTest]
    public function rememberState(): void
    {
        $this->hadFormat = \array_key_exists('VAR_DUMPER_FORMAT', $_SERVER);
        $this->previousFormat = $_SERVER['VAR_DUMPER_FORMAT'] ?? null;
        unset($_SERVER['VAR_DUMPER_FORMAT']);

        $this->previousHandler = VarDumper::setHandler(null);
        VarDumper::setHandler($this->previousHandler);
    }

    #[AfterTest]
    public function restoreState(): void
    {
        VarDumper::setHandler($this->previousHandler);

        unset($_SERVER['VAR_DUMPER_FORMAT']);
        if ($this->hadFormat) {
            $_SERVER['VAR_DUMPER_FORMAT'] = $this->previousFormat;
        }
    }

    public function installsVarDumperHandler(): void
    {
        $marker = static function (mixed $var): void {};
        VarDumper::setHandler($marker);

        (new DumperBootloader())->init();

        $installed = VarDumper::setHandler(null);
        Assert::notNull($installed);
        Assert::notSame($installed, $marker);
    }

    public function keepsHandlerWhenDumperFormatIsForced(): void
    {
        $marker = static function (mixed $var): void {};
        VarDumper::setHandler($marker);
        $_SERVER['VAR_DUMPER_FORMAT'] = 'html';

        (new DumperBootloader())->init();

        Assert::same(VarDumper::setHandler(null), $marker);
    }

    public function dumpsHtmlIntoActiveOutputBuffer(): void
    {
        (new DumperBootloader())->init();

        \ob_start();
        try {
            VarDumper::dump('spiral-value');
        } finally {
            $output = (string) \ob_get_clean();
        }

        Assert::string($output)
            ->contains('Sfdump = window.Sfdump')
            ->contains('sf-dump')
            ->contains('spiral-value');
    }

    public function endsEveryHtmlDumpWithBlankLine(): void
    {
        (new DumperBootloader())->init();

        \ob_start();
        try {
            VarDumper::dump('first');
            VarDumper::dump('second');
        } finally {
            $output = (string) \ob_get_clean();
        }

        Assert::same(\substr_count($output, "</script>\n\n"), 2);
        Assert::string($output)->matchesRegex('~</script>\n\n$~D');
    }

    public function skipsCliDumperWhenOutputIsBuffered(): void
    {
        (new DumperBootloader())->init();
        $stderr = \fopen('php://memory', 'w+b');
        self::installedCliDumper()->setOutput($stderr);

        \ob_start();
        try {
            VarDumper::dump('spiral-value');
        } finally {
            \ob_end_clean();
        }

        \rewind($stderr);
        Assert::same(\stream_get_contents($stderr), '');
    }

    public function colorsCliDumpEvenWhenStreamIsNotTerminal(): void
    {
        (new DumperBootloader())->init();
        $stream = \fopen('php://memory', 'w+b');

        self::installedCliDumper()->dump((new VarCloner())->cloneVar('spiral-value'), $stream);

        \rewind($stream);
        Assert::string(\stream_get_contents($stream))
            ->contains("\033[")
            ->contains('spiral-value');
    }

    public function keepsDumpLabelInHtmlOutput(): void
    {
        (new DumperBootloader())->init();

        \ob_start();
        try {
            VarDumper::dump(42, 'user');
        } finally {
            $output = (string) \ob_get_clean();
        }

        Assert::string($output)->contains('<span class=sf-dump-label>user</span>');
    }

    public function repeatsHtmlHeaderForEveryDump(): void
    {
        (new DumperBootloader())->init();

        \ob_start();
        try {
            VarDumper::dump('first');
            VarDumper::dump('second');
        } finally {
            $output = (string) \ob_get_clean();
        }

        Assert::same(\substr_count($output, 'Sfdump = window.Sfdump'), 2);
    }

    public function indentsNestedHtmlDumpLinesByDepth(): void
    {
        (new DumperBootloader())->init();

        \ob_start();
        try {
            VarDumper::dump(['outer' => ['inner' => 'deep-value']]);
        } finally {
            $output = (string) \ob_get_clean();
        }

        Assert::string($output)
            ->matchesRegex('/^ {2}"<span class=sf-dump-key>outer</m')
            ->matchesRegex('/^ {4}"<span class=sf-dump-key>inner</m')
            ->contains('deep-value');
    }

    /**
     * Testo buffers test output, so the handler never reaches its CLI branch; the dumper it
     * captured is checked directly instead.
     */
    private static function installedCliDumper(): CliDumper
    {
        $handler = VarDumper::setHandler(null);
        VarDumper::setHandler($handler);

        $dumper = (new \ReflectionFunction(\Closure::fromCallable($handler)))->getClosureUsedVariables()['cliDumper'];
        Assert::instanceOf($dumper, CliDumper::class);

        return $dumper;
    }
}
