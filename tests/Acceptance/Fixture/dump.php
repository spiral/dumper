<?php

declare(strict_types=1);

use Spiral\Debug\Bootloader\DumperBootloader;

(new DumperBootloader())->init();

dump(['acceptance' => 'cli-value']);
