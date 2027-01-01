<?php

declare(strict_types=1);

final class DataFlowTest extends CommonStubsTestCase
{
    public function testIsHexString(): void
    {
        $this->assertTrue($this->call('IsHexString', ['']));
        $this->assertTrue($this->call('IsHexString', ['00ffAB']));
        $this->assertFalse($this->call('IsHexString', ['abc']));
        $this->assertFalse($this->call('IsHexString', ['zz']));
        // große Pakete: kein Abbruch (früher PCRE JIT stack limit)
        $this->assertTrue($this->call('IsHexString', [str_repeat('ab', 2000000)]));
    }

    public function testEncodeDecodeRoundtrip(): void
    {
        $data = ['DataID' => '{1234}', 'Buffer' => "äöü\x00\xff{\"a\":1}", 'Payload' => 'x', 'Other' => 'bleibt'];
        $enc = $this->call('DataFlowEncode', [$data]);
        $j = json_decode($enc, true);
        $this->assertSame(bin2hex($data['Buffer']), $j['Buffer']);
        $this->assertSame(bin2hex('x'), $j['Payload']);
        $this->assertSame('bleibt', $j['Other']);
        $this->assertSame($data, $this->call('DataFlowDecode', [$enc]));
    }

    public function testEncodeLeavesNonStrings(): void
    {
        $j = json_decode($this->call('DataFlowEncode', [['Buffer' => ['a' => 1]]]), true);
        $this->assertSame(['a' => 1], $j['Buffer']);
    }

    public function testDecodeInvalid(): void
    {
        $this->assertFalse($this->call('DataFlowDecode', ['kein json']));
        $this->assertFalse($this->call('DataFlowDecode', ['{"Buffer":"nicht hex"}']));
        $this->assertCount(2, $this->host->debugLog);
    }

    public function testResult(): void
    {
        $this->assertSame(bin2hex('ok'), $this->call('DataFlowEncodeResult', ['ok']));
        $this->assertSame('ok', $this->call('DataFlowDecodeResult', [bin2hex('ok')]));
        $this->assertFalse($this->call('DataFlowDecodeResult', [false]));
        $this->assertFalse($this->call('DataFlowDecodeResult', ['xyz']));
    }

    public function testDebugExcerpt(): void
    {
        $this->assertSame('abc', $this->call('DataFlowDebugExcerpt', ['abc']));
        $this->assertSame('ab... (5 bytes)', $this->call('DataFlowDebugExcerpt', ['abcde', 2]));
    }
}
