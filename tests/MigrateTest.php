<?php

declare(strict_types=1);

final class MigrateTest extends CommonStubsTestCase
{
    public function testDecode(): void
    {
        $this->assertFalse($this->call('MigrateDecode', ['kaputt']));
        $d = $this->call('MigrateDecode', ['{"configuration":{"a":1}}']);
        $this->assertSame([], $d['attributes']);
        $this->assertSame(['a' => 1], $d['configuration']);
    }

    public function testEncodeKeepsObjects(): void
    {
        // leere Listen müssen als Objekt kodiert werden, sonst lehnt Symcon die Migration ab
        $this->assertSame('{"attributes":{},"configuration":{}}', $this->call('MigrateEncode', [['attributes' => [], 'configuration' => []]]));
        $this->assertSame('{"attributes":{},"configuration":{}}', $this->call('MigrateEncode', [[]]));
        $this->assertSame('{"attributes":{"x":"1"},"configuration":{"a":true}}', $this->call('MigrateEncode', [['attributes' => ['x' => '1'], 'configuration' => ['a' => true]]]));
    }

    public function testRoundtrip(): void
    {
        $json = '{"attributes":{"UpdateInfo":"{\"Version\":\"2.0\"}"},"configuration":{"use_presentation":true,"list":"[]"}}';
        $this->assertSame($json, $this->call('MigrateEncode', [$this->call('MigrateDecode', [$json])]));
    }

    public function testGetVersion(): void
    {
        $this->assertSame('', $this->call('MigrateGetVersion', [['attributes' => []]]));
        $this->assertSame('', $this->call('MigrateGetVersion', [['attributes' => ['UpdateInfo' => 'x']]]));
        $this->assertSame('2.0', $this->call('MigrateGetVersion', [['attributes' => ['UpdateInfo' => '{"Version":"2.0"}']]]));
        $this->assertSame('2.1', $this->call('MigrateGetVersion', [['attributes' => ['UpdateInfo' => '{"Version":"2.0","Migrated":"2.1"}']]]));
    }

    public function testPresentationProperty(): void
    {
        $data = ['configuration' => []];
        $this->assertTrue($this->call('MigratePresentationProperty', [&$data]));
        $this->assertFalse($data['configuration']['use_presentation']);

        $data = ['configuration' => ['use_presentation' => true]];
        $this->assertFalse($this->call('MigratePresentationProperty', [&$data]));
        $this->assertTrue($data['configuration']['use_presentation']);
    }
}
