<?php

declare(strict_types=1);

use Spiral\Debug\Bootloader\DumperBootloader;

require __DIR__ . '/../../../vendor/autoload.php';

(new DumperBootloader())->init();

// Set after `init()`, which leaves the handler alone once a format is forced. Older trap releases ignore
// VAR_DUMPER_SERVER from the environment unless VAR_DUMPER_FORMAT is set as well.
$_SERVER['VAR_DUMPER_FORMAT'] = 'server';

trap(['acceptance' => 'trap-value']);
