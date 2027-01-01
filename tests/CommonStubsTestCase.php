<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

abstract class CommonStubsTestCase extends TestCase
{
    protected TestHost $host;

    protected function setUp(): void
    {
        $this->host = (new ReflectionClass(TestHost::class))->newInstanceWithoutConstructor();
    }

    // private Funktion des Traits aufrufen; Parameter per Referenz als Referenz im Array übergeben
    protected function call(string $name, array $args = [])
    {
        $m = new ReflectionMethod($this->host, $name);
        return $m->invokeArgs($this->host, $args);
    }
}
