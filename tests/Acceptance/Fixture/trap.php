<?php

declare(strict_types=1);

use Spiral\Debug\Bootloader\DumperBootloader;

(new DumperBootloader())->init();

trap(['acceptance' => 'trap-value']);
