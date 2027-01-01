<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

final class PresentationTest extends CommonStubsTestCase
{
    public static function placeholderProvider(): array
    {
        return [
            ['Aus', false],
            ['%d', ['prefix' => '', 'suffix' => '', 'digits' => null]],
            ['%d%%', ['prefix' => '', 'suffix' => '%', 'digits' => null]],
            ['ab %.1f kWh', ['prefix' => 'ab ', 'suffix' => ' kWh', 'digits' => 1]],
            ['%5.2f', ['prefix' => '', 'suffix' => '', 'digits' => 2]],
            ['100%% voll', false],
            ['%d von %d', false],
            ['%s', false],
        ];
    }

    #[DataProvider('placeholderProvider')]
    public function testParseProfilePlaceholder(string $name, $expected): void
    {
        $this->assertSame($expected, $this->call('ParseProfilePlaceholder', [$name]));
    }

    private function enumDef(int $varType = VARIABLETYPE_INTEGER): array
    {
        return [
            'varType'      => $varType,
            'suffix'       => '',
            'min'          => 0,
            'max'          => 2,
            'icon'         => 'Gear',
            'associations' => [
                ['Wert' => 0, 'Name' => 'Aus', 'Farbe' => -1],
                ['Wert' => 1, 'Name' => 'Ein', 'Farbe' => 0x00FF00, 'Icon' => 'Power'],
                ['Wert' => 2, 'Name' => 'Auto', 'Farbe' => -1],
            ],
        ];
    }

    public function testEnumerationWithAction(): void
    {
        $p = $this->call('VarProfile2Presentation', [$this->enumDef(), true]);
        $this->assertSame(VARIABLE_PRESENTATION_ENUMERATION, $p['PRESENTATION']);
        $this->assertSame('Gear', $p['ICON']);
        $opts = json_decode($p['OPTIONS'], true);
        $this->assertCount(3, $opts);
        $this->assertSame(['Value' => 1, 'Caption' => 'Ein', 'IconActive' => true, 'IconValue' => 'Power', 'Color' => 0x00FF00], $opts[1]);
        $this->assertArrayNotHasKey('Color', $opts[0]);
    }

    public function testIntervalsWithoutAction(): void
    {
        $p = $this->call('VarProfile2Presentation', [$this->enumDef(), false]);
        $this->assertSame(VARIABLE_PRESENTATION_VALUE_PRESENTATION, $p['PRESENTATION']);
        $this->assertTrue($p['INTERVALS_ACTIVE']);
        $iv = json_decode($p['INTERVALS'], true);
        $this->assertCount(3, $iv);
        $this->assertSame([0, 0, 'Aus'], [$iv[0]['IntervalMinValue'], $iv[0]['IntervalMaxValue'], $iv[0]['ConstantValue']]);
        $this->assertSame([1, 1], [$iv[1]['IntervalMinValue'], $iv[1]['IntervalMaxValue']]);
        $this->assertSame([2, 2147483647], [$iv[2]['IntervalMinValue'], $iv[2]['IntervalMaxValue']]);
        $this->assertTrue($iv[1]['ColorActive']);
        // immer alle Felder (sonst Standardwerte je Darstellung)
        foreach ($iv as $i) {
            $this->assertCount(17, $i);
        }
    }

    public function testBoolOptionsWithoutAction(): void
    {
        $def = [
            'varType'      => VARIABLETYPE_BOOLEAN,
            'associations' => [
                ['Wert' => false, 'Name' => 'Nein', 'Farbe' => -1],
                ['Wert' => true, 'Name' => 'Ja', 'Farbe' => 0xFF0000],
            ],
        ];
        $p = $this->call('VarProfile2Presentation', [$def, false]);
        $opts = json_decode($p['OPTIONS'], true);
        $this->assertSame(['Value' => true, 'Caption' => 'Ja', 'ColorActive' => true, 'ColorValue' => 0xFF0000], $opts[1]);
    }

    public function testPlaceholderSlider(): void
    {
        $def = [
            'varType'      => VARIABLETYPE_INTEGER,
            'suffix'       => '',
            'min'          => 0,
            'max'          => 100,
            'stepSize'     => 0,
            'associations' => [
                ['Wert' => 0, 'Name' => 'Aus', 'Farbe' => -1],
                ['Wert' => 1, 'Name' => '%d%%', 'Farbe' => -1],
            ],
        ];
        $p = $this->call('VarProfile2Presentation', [$def, true]);
        $this->assertSame(VARIABLE_PRESENTATION_SLIDER, $p['PRESENTATION']);
        $this->assertSame(1, $p['STEP_SIZE']);
        $iv = json_decode($p['INTERVALS'], true);
        $this->assertArrayNotHasKey('ColorActive', $iv[0]);
        $this->assertSame(['%', true], [$iv[1]['SuffixValue'], $iv[1]['SuffixActive']]);

        // ohne Bereich: kein Schieberegler möglich → Profil bleibt
        $def['max'] = 0;
        $this->assertNull($this->call('VarProfile2Presentation', [$def, true]));
    }

    public function testBelowFirstAssociationEmpty(): void
    {
        $def = [
            'varType'      => VARIABLETYPE_FLOAT,
            'suffix'       => ' °C',
            'min'          => -10,
            'digits'       => 1,
            'associations' => [
                ['Wert' => 0, 'Name' => 'kalt', 'Farbe' => -1],
                ['Wert' => 20, 'Name' => '%.1f', 'Farbe' => -1],
            ],
        ];
        $iv = $this->call('VarProfile2Intervals', [$def]);
        $this->assertCount(3, $iv);
        $this->assertSame([-10, -0.000001, '°C'], [$iv[0]['IntervalMinValue'], $iv[0]['IntervalMaxValue'], $iv[0]['ConstantValue']]);
        $this->assertSame('kalt °C', $iv[1]['ConstantValue']);
        $this->assertSame([' °C', 1], [$iv[2]['SuffixValue'], $iv[2]['DigitsValue']]);
        $this->assertSame(1e12, $iv[2]['IntervalMaxValue']);
    }

    public function testSimplePresentation(): void
    {
        $def = ['varType' => VARIABLETYPE_FLOAT, 'suffix' => ' W', 'digits' => 1, 'min' => 0, 'max' => 0, 'icon' => 'Electricity'];
        $p = $this->call('VarProfile2SimplePresentation', [$def, false]);
        $this->assertSame(VARIABLE_PRESENTATION_VALUE_PRESENTATION, $p['PRESENTATION']);
        $this->assertSame([1, ' W', 'Electricity'], [$p['DIGITS'], $p['SUFFIX'], $p['ICON']]);
        $neg = json_decode($p['INTERVALS'], true)[0];
        $this->assertSame(-0.05, $neg['IntervalMaxValue']);
        $this->assertTrue($neg['ContentColorActive']);

        // dBm: keine rote Schrift für negative Werte
        $def['suffix'] = ' dBm';
        $this->assertArrayNotHasKey('INTERVALS', $this->call('VarProfile2SimplePresentation', [$def, false]));

        // mit Aktion ohne Bereich: Profil bleibt; mit Bereich Schieberegler
        $this->assertNull($this->call('VarProfile2SimplePresentation', [$def, true]));
        $def['max'] = 10;
        $p = $this->call('VarProfile2SimplePresentation', [$def, true]);
        $this->assertSame([VARIABLE_PRESENTATION_SLIDER, 0.1], [$p['PRESENTATION'], $p['STEP_SIZE']]);

        $this->assertSame(['PRESENTATION' => VARIABLE_PRESENTATION_VALUE_INPUT], $this->call('VarProfile2SimplePresentation', [['varType' => VARIABLETYPE_STRING], true]));
        $this->assertNull($this->call('VarProfile2SimplePresentation', [['varType' => VARIABLETYPE_BOOLEAN], false]));
    }

    public function testStandardProfiles(): void
    {
        $p = $this->call('StandardProfile2Presentation', ['~UnixTimestampDate', VARIABLETYPE_INTEGER, false]);
        $this->assertSame([VARIABLE_PRESENTATION_DATE_TIME, 1, 0], [$p['PRESENTATION'], $p['DATE'], $p['TIME']]);
        $this->assertNull($this->call('StandardProfile2Presentation', ['~UnixTimestamp', VARIABLETYPE_STRING, false]));
        $this->assertSame(VARIABLE_PRESENTATION_WEB_CONTENT, $this->call('StandardProfile2Presentation', ['~HTMLBox', VARIABLETYPE_STRING, false])['PRESENTATION']);
        $this->assertSame(['PRESENTATION' => VARIABLE_PRESENTATION_SWITCH], $this->call('StandardProfile2Presentation', ['~Switch', VARIABLETYPE_BOOLEAN, true]));
        $p = $this->call('StandardProfile2Presentation', ['~Intensity.1', VARIABLETYPE_FLOAT, true]);
        $this->assertSame([VARIABLE_PRESENTATION_SLIDER, true, 0.05], [$p['PRESENTATION'], $p['PERCENTAGE'], $p['STEP_SIZE']]);
        $this->assertNull($this->call('StandardProfile2Presentation', ['~Temperature', VARIABLETYPE_FLOAT, false]));
    }

    public function testScaledValue(): void
    {
        $p = $this->call('ScaledValuePresentation', ['Wh', 1]);
        $this->assertSame([' kWh', 2], [$p['SUFFIX'], $p['DIGITS']]);
        $iv = json_decode($p['INTERVALS'], true);
        $this->assertCount(8, $iv);
        // Anzeige = Wert / ConversionFactor; Wert liegt in kWh vor → Stufe Wh: Faktor 0.001 für Werte unter 1 kWh
        $this->assertEquals([0, 0.001, ' Wh'], [$iv[0]['IntervalMinValue'], $iv[0]['ConversionFactor'], $iv[0]['SuffixValue']]);
        $this->assertEquals([1, 1, ' kWh'], [$iv[2]['IntervalMinValue'], $iv[2]['ConversionFactor'], $iv[2]['SuffixValue']]);
        $this->assertEquals([1000, 1000, ' MWh'], [$iv[4]['IntervalMinValue'], $iv[4]['ConversionFactor'], $iv[4]['SuffixValue']]);
        $this->assertTrue($iv[1]['ContentColorActive']);
        $this->assertEquals(1e15, $iv[6]['IntervalMaxValue']);
    }

    public function testDataRate(): void
    {
        $p = $this->call('DataRatePresentation', ['MBit/s']);
        $iv = json_decode($p['INTERVALS'], true);
        $this->assertCount(4, $iv);
        foreach ($iv as $i) {
            $this->assertGreaterThanOrEqual(0, $i['IntervalMinValue']);
        }
        $this->assertSame(' MBit/s', $p['SUFFIX']);
        $this->assertNull($this->call('DataRatePresentation', ['MB/s']));
    }

    public function testDuration(): void
    {
        $p = $this->call('DurationPresentation', ['s', 'd']);
        $iv = json_decode($p['INTERVALS'], true);
        $this->assertSame([' s', ' min', ' h', ' d'], array_column($iv, 'SuffixValue'));
        $this->assertSame([1, 60, 3600, 86400], array_column($iv, 'ConversionFactor'));
        $this->assertSame(59.999999, $iv[0]['IntervalMaxValue']);
        $this->assertNull($this->call('DurationPresentation', ['h', 's']));
        $this->assertNull($this->call('DurationPresentation', ['x', 'h']));
    }
}
