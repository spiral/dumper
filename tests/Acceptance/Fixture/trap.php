<?php

declare(strict_types=1);

use Spiral\Debug\Bootloader\DumperBootloader;

require __DIR__ . '/../../../vendor/autoload.php';

(new DumperBootloader())->init();

trap(['acceptance' => 'trap-value']);
