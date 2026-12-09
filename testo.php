<?php

declare(strict_types=1);

use Testo\Application\Config\ApplicationConfig;
use Testo\Application\Config\FinderConfig;
use Testo\Application\Config\SuiteConfig;

return new ApplicationConfig(
    src: ['src'],
    suites: [
        new SuiteConfig(
            name: 'Unit',
            location: ['tests/Unit'],
        ),
        new SuiteConfig(
            name: 'Acceptance',
            // Fixtures are scripts the tests run in subprocesses; loading them during discovery would execute them.
            location: new FinderConfig(
                include: ['tests/Acceptance'],
                exclude: ['tests/Acceptance/Fixture'],
            ),
        ),
    ],
);
