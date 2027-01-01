<?php

declare(strict_types=1);

// Modul-Klasse für die Tests von CommonMaintainHook(): die Funktionen, die den Kernel brauchen
//   (Registrieren, Abmelden, Besitzer), sind durch Aufzeichnungen ersetzt.
class HookTestHost extends TestHost
{
    use StubsCommonLib;

    public array $calls = [];
    public array $owners = [];
    public bool $registerResult = true;

    public function setInstanceID(int $id): void
    {
        $this->InstanceID = $id;
    }

    private function HookOwner(string $ident): int
    {
        return $this->owners[$this->HookPath($ident)] ?? 0;
    }

    private function CommonRegisterHook(string $ident)
    {
        $this->calls[] = 'register ' . $ident;
        return $this->registerResult;
    }

    private function CommonUnregisterHook(string $ident)
    {
        $this->calls[] = 'unregister ' . $ident;
        return true;
    }
}
