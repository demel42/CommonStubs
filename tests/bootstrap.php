<?php

declare(strict_types=1);

// Bootstrap der PHPUnit-Tests für CommonStubs
//   Symcon-Stubs (IPSModuleStrict, Konstanten, IPS_*): Pfad über die Umgebungsvariable SYMCON_STUBS,
//   sonst ../SymconStubs neben CommonStubs bzw. ~/.local/share/phpstan/SymconStubs

$candidates = [
    (string) getenv('SYMCON_STUBS'),
    __DIR__ . '/../../SymconStubs',
    (string) getenv('HOME') . '/.local/share/phpstan/SymconStubs',
];
$stubs = '';
foreach ($candidates as $dir) {
    if ($dir != '' && is_file($dir . '/autoload.php')) {
        $stubs = $dir;
        break;
    }
}
if ($stubs == '') {
    fwrite(STDERR, 'SymconStubs nicht gefunden (Umgebungsvariable SYMCON_STUBS setzen)' . PHP_EOL);
    exit(1);
}

require_once $stubs . '/autoload.php';
require_once __DIR__ . '/../common.php';
require_once __DIR__ . '/TestHost.php';
require_once __DIR__ . '/HookTestHost.php';
require_once __DIR__ . '/CommonStubsTestCase.php';
