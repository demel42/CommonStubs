<?php

declare(strict_types=1);

// Modul-Klasse für die Tests: bindet den Trait ein, ohne Symcon-Kernel (Instanz ohne Konstruktor erzeugt).
//   Debug-Ausgaben und Buffer landen in Arrays, damit die Tests sie prüfen können.
class TestHost extends IPSModuleStrict
{
    use StubsCommonLib;

    public array $debugLog = [];
    public array $buffers = [];

    protected function SendDebug(string $Message, string $Data, int $Format): bool
    {
        $this->debugLog[] = [$Message, $Data];
        return true;
    }

    protected function GetBuffer(string $Name): string
    {
        return $this->buffers[$Name] ?? '';
    }

    protected function SetBuffer(string $Name, string $Data): bool
    {
        $this->buffers[$Name] = $Data;
        return true;
    }
}
