<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

final class HelpersTest extends CommonStubsTestCase
{
    public function testGetArrayElem(): void
    {
        $data = ['a' => ['b' => ['c' => 5]], 'z' => 0, 'n' => null];

        $this->assertSame(5, $this->call('GetArrayElem', [$data, 'a.b.c', 'x']));
        $this->assertSame(['c' => 5], $this->call('GetArrayElem', [$data, 'a.b', []]));
        $this->assertSame('x', $this->call('GetArrayElem', [$data, 'a.x.c', 'x']));
        $this->assertSame(0, $this->call('GetArrayElem', [$data, 'z', 'x']));
        // null gilt wie bei isset() als nicht vorhanden
        $this->assertSame('x', $this->call('GetArrayElem', [$data, 'n', 'x']));
        $this->assertSame('x', $this->call('GetArrayElem', ['kein array', 'a', 'x']));

        $fnd = false;
        $this->call('GetArrayElem', [$data, 'a.b.c', 'x', &$fnd]);
        $this->assertTrue($fnd);
        $this->call('GetArrayElem', [$data, 'a.q', 'x', &$fnd]);
        $this->assertFalse($fnd);
    }

    public function testBool2str(): void
    {
        $this->assertSame('true', $this->call('bool2str', [true]));
        $this->assertSame('false', $this->call('bool2str', [false]));
    }

    public static function durationProvider(): array
    {
        return [
            [0, ''],
            [5, '5s'],
            [65, '1m5s'],
            [3600, '1h'],
            [3725, '1h2m5s'],
            [1.5, '1s500ms'],
            [0.25, '250ms'],
        ];
    }

    #[DataProvider('durationProvider')]
    public function testSeconds2duration(float $val, string $expected): void
    {
        $this->assertSame($expected, $this->call('seconds2duration', [$val]));
    }

    public static function sizeProvider(): array
    {
        return [
            [-1, ''],
            [0, '0B'],
            [512, '512B'],
            [1024, '1K'],
            [1536, '1.5K'],
            [1048576, '1M'],
            [5 * 1024 ** 3, '5G'],
        ];
    }

    #[DataProvider('sizeProvider')]
    public function testSize2str(int $size, string $expected): void
    {
        $this->assertSame($expected, $this->call('size2str', [$size]));
    }

    public static function msecProvider(): array
    {
        return [
            [-1, ''],
            [0, '0ms'],
            [999, '999ms'],
            [1234, '1.234s'],
            [3456, '3.46s'],
            [12345, '12.3s'],
            [123456, '123s'],
        ];
    }

    #[DataProvider('msecProvider')]
    public function testMsec2str(int $msec, string $expected): void
    {
        $this->assertSame($expected, $this->call('msec2str', [$msec]));
    }

    public function testBits(): void
    {
        $this->assertSame('00000101', $this->call('bitmap2str', [5, 8]));
        $this->assertSame('1', $this->call('bitmap2str', [5, 1]));
        $this->assertSame(0b1101, $this->call('bit_set', [0b0101, 3]));
        $this->assertSame(0b0100, $this->call('bit_clear', [0b0101, 0]));
        $this->assertTrue($this->call('bit_test', [0b0100, 2]));
        $this->assertFalse($this->call('bit_test', [0b0100, 1]));
    }

    public static function floatProvider(): array
    {
        return [
            [1.0, -1, '1'],
            [1.5, -1, '1.5'],
            [1.25, 1, '1.3'],
            [1.25, 5, '1.25'],
            [-2.5, -1, '-2.5'],
        ];
    }

    #[DataProvider('floatProvider')]
    public function testFormatFloat(float $number, int $dec, string $expected): void
    {
        $this->assertSame($expected, $this->call('format_float', [$number, $dec]));
    }

    public function testIsValidID(): void
    {
        $this->assertFalse($this->call('IsValidID', [0]));
        $this->assertFalse($this->call('IsValidID', [OBJECTID_INVALID]));
        $this->assertFalse($this->call('IsValidID', [9999]));
        $this->assertTrue($this->call('IsValidID', [10000]));
        $this->assertTrue($this->call('IsValidID', [59999]));
        $this->assertFalse($this->call('IsValidID', [60000]));
    }

    public function testFormRowCount(): void
    {
        $this->assertSame(5, $this->call('FormRowCount', [[]]));
        $this->assertSame(7, $this->call('FormRowCount', [array_fill(0, 7, 1)]));
        $this->assertSame(20, $this->call('FormRowCount', [array_fill(0, 30, 1)]));
        $this->assertSame(3, $this->call('FormRowCount', [[1], 3, 10]));
    }

    public function testVersion2num(): void
    {
        $this->assertSame(2001000, $this->call('version2num', ['2.1']));
        $this->assertSame(2001003, $this->call('version2num', ['2.1.3']));
        $this->assertSame(10000000, $this->call('version2num', ['10']));
        $this->assertSame(1002000, $this->call('version2num', [['Version' => '1.2']]));
        $this->assertTrue($this->call('version2num', ['2.10']) > $this->call('version2num', ['2.9']));
    }

    public function testVersion2str(): void
    {
        $this->assertSame('', $this->call('version2str', [[]]));
        $this->assertSame('2.1', $this->call('version2str', [['Version' => '2.1']]));
        $this->assertSame('2.1#143', $this->call('version2str', [['Version' => '2.1', 'Build' => 143]]));
        $tstamp = mktime(13, 41, 0, 12, 31, 2026);
        $this->assertSame('2.1#143 (31.12.2026 13:41:00)', $this->call('version2str', [['Version' => '2.1', 'Build' => 143, 'Date' => $tstamp]]));
    }

    public function testRegexpPattern(): void
    {
        $this->assertFalse($this->call('RegexpPattern', ['', false]));
        $this->assertFalse($this->call('RegexpPattern', ['gibtsnicht', false]));
        $this->assertSame('^/hook/[-a-zA-Z0-9_]+$|^$', $this->call('RegexpPattern', ['hook', true]));

        $re = fn ($type) => '#' . $this->call('RegexpPattern', [$type, false]) . '#';
        $this->assertSame(1, preg_match($re('hook'), '/hook/Notice_1'));
        $this->assertSame(0, preg_match($re('hook'), '/hook/a/b'));
        $this->assertSame(1, preg_match($re('ip'), '192.168.1.10'));
        $this->assertSame(0, preg_match($re('ip'), '192.168.1'));
        $this->assertSame(1, preg_match($re('telno'), '+49 30 1234567'));
        $this->assertSame(1, preg_match($re('telno'), '030/1234567'));
        $this->assertSame(1, preg_match($re('mail'), 'name@example.com'));
        $this->assertSame(1, preg_match($re('mail'), 'first.last+tag@sub.example.org'));
        $this->assertSame(1, preg_match($re('mail'), 'a@b.de'));
        $this->assertSame(0, preg_match($re('mail'), 'a[b@example.com'));
        $this->assertSame(0, preg_match($re('mail'), 'name@example'));
        $this->assertSame(0, preg_match($re('mail'), 'name@example.c'));

        $this->call('RegexpPattern', ['gibtsnicht', false]);
        $this->assertSame('pattern "gibtsnicht" not found', end($this->host->debugLog)[1]);
    }
}
