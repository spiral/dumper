<?php

declare(strict_types=1);

namespace Spiral\Debug\Tests\Acceptance;

use Spiral\Debug\Tests\Acceptance\Support\Sandbox;
use Testo\Assert;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

/**
 * A script boots `DumperBootloader` and calls `dump()` in a real PHP process.
 */
#[Test]
final class CliDumpTest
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

    public function dumpsToStderrWithColors(): void
    {
        $result = $this->sandbox->php([Sandbox::fixture('dump.php')]);

        Assert::same($result->exitCode, 0, $result->stderr);
        Assert::same($result->stdout, '');
        Assert::string($result->stderr)
            ->contains('cli-value')
            ->contains("\033[");
    }

    public function dumpsHtmlIntoActiveOutputBuffer(): void
    {
        $result = $this->sandbox->php([Sandbox::fixture('buffered-dump.php')]);

        Assert::same($result->exitCode, 0, $result->stderr);
        Assert::same($result->stderr, '');
        Assert::string($result->stdout)
            ->contains('sf-dump')
            ->contains('html-value');
    }

    public function leavesHandlerToVarDumperWhenFormatIsForced(): void
    {
        $result = $this->sandbox->php([Sandbox::fixture('dump.php')], ['VAR_DUMPER_FORMAT' => 'cli']);

        Assert::same($result->exitCode, 0, $result->stderr);
        Assert::same($result->stderr, '');
        Assert::string($result->stdout)->contains('cli-value');
    }
}
