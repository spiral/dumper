<?php

declare(strict_types=1);

use Spiral\Debug\Bootloader\DumperBootloader;

(new DumperBootloader())->init();

\ob_start();
dump(['acceptance' => 'html-value']);
\ob_end_flush();
