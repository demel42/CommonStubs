<?php

declare(strict_types=1);

// CommonMaintainHook(): Registrieren, Abmelden des vorherigen Hooks, Buffer "RegisteredHook"
final class MaintainHookTest extends CommonStubsTestCase
{
    private HookTestHost $hh;

    protected function setUp(): void
    {
        $this->hh = (new ReflectionClass(HookTestHost::class))->newInstanceWithoutConstructor();
        $this->hh->setInstanceID(12345);
        $this->host = $this->hh;
    }

    private function maintain(string $ident): bool
    {
        return (new ReflectionMethod($this->hh, 'CommonMaintainHook'))->invoke($this->hh, $ident);
    }

    public function testFirstRegistration(): void
    {
        $this->assertTrue($this->maintain('/hook/abc'));
        $this->assertSame(['register abc'], $this->hh->calls);
        $this->assertSame('abc', $this->hh->buffers['RegisteredHook']);
    }

    public function testSameHookAgainDoesNotUnregister(): void
    {
        $this->hh->buffers['RegisteredHook'] = 'abc';
        $this->maintain('/hook/abc');
        $this->assertSame(['register abc'], $this->hh->calls);
    }

    public function testChangedHookUnregistersOwnPrevious(): void
    {
        $this->hh->buffers['RegisteredHook'] = 'abc';
        $this->hh->owners = ['abc' => 12345];
        $this->maintain('/hook/xyz');
        $this->assertSame(['unregister abc', 'register xyz'], $this->hh->calls);
        $this->assertSame('xyz', $this->hh->buffers['RegisteredHook']);
    }

    public function testChangedHookKeepsForeignPrevious(): void
    {
        $this->hh->buffers['RegisteredHook'] = 'abc';
        $this->hh->owners = ['abc' => 54321];
        $this->maintain('/hook/xyz');
        $this->assertSame(['register xyz'], $this->hh->calls);
    }

    public function testPreviousOwnerUnknownIsUnregistered(): void
    {
        $this->hh->buffers['RegisteredHook'] = 'abc';
        $this->hh->owners = ['abc' => -1];
        $this->maintain('xyz');
        $this->assertSame(['unregister abc', 'register xyz'], $this->hh->calls);
    }

    public function testEmptyIdentUnregistersOnly(): void
    {
        $this->hh->buffers['RegisteredHook'] = 'abc';
        $this->hh->owners = ['abc' => 12345];
        $this->assertTrue($this->maintain(''));
        $this->assertSame(['unregister abc'], $this->hh->calls);
        $this->assertSame('', $this->hh->buffers['RegisteredHook']);
    }

    public function testEmptyIdentWithoutPreviousDoesNothing(): void
    {
        $this->assertTrue($this->maintain(''));
        $this->assertSame([], $this->hh->calls);
    }

    public function testFailedRegistrationClearsBuffer(): void
    {
        $this->hh->registerResult = false;
        $this->assertFalse($this->maintain('/hook/abc'));
        $this->assertSame('', $this->hh->buffers['RegisteredHook']);
    }
}
