<?php

declare(strict_types=1);

// Gesammelte Werte: ObservationsMerge() (Zusammenführen, Änderungen, Obergrenze) und ObservationsText() (Übersicht)
final class ObservationsTest extends CommonStubsTestCase
{
    private function merge(array $obs, array $items, int $now, int $max = 500): array
    {
        return $this->call('ObservationsMerge', [$obs, $items, $now, $max]);
    }

    private function empty(): array
    {
        return ['since' => 0, 'dropped' => 0, 'entries' => []];
    }

    public function testFirstOccurrence(): void
    {
        $obs = $this->merge($this->empty(), [['programType', ['type' => 1, 'raw' => 4], ['localized' => 'Pflege', 'mapped' => '']]], 1000);
        $this->assertSame(1000, $obs['since']);
        $this->assertCount(1, $obs['entries']);
        $e = array_values($obs['entries'])[0];
        $this->assertSame('programType', $e['group']);
        $this->assertSame(['raw' => 4, 'type' => 1], $e['key']);
        $this->assertSame(1, $e['count']);
        $this->assertSame(1000, $e['first']);
        $this->assertSame(1000, $e['last']);
        $this->assertSame([], $e['history']);
    }

    public function testSameKeyCountsOnce(): void
    {
        $item = ['programType', ['type' => 1, 'raw' => 4], ['localized' => 'Pflege']];
        $obs = $this->merge($this->empty(), [$item], 1000);
        $obs = $this->merge($obs, [$item, $item], 2000);
        $this->assertCount(1, $obs['entries']);
        $e = array_values($obs['entries'])[0];
        $this->assertSame(3, $e['count']);
        $this->assertSame(1000, $e['first']);
        $this->assertSame(2000, $e['last']);
        $this->assertSame(1000, $obs['since']);
    }

    public function testKeyOrderDoesNotMatter(): void
    {
        $obs = $this->merge($this->empty(), [['g', ['a' => 1, 'b' => 2], []]], 1000);
        $obs = $this->merge($obs, [['g', ['b' => 2, 'a' => 1], []]], 1001);
        $this->assertCount(1, $obs['entries']);
    }

    public function testGroupsAreSeparate(): void
    {
        $obs = $this->merge($this->empty(), [['g1', ['raw' => 1], []], ['g2', ['raw' => 1], []]], 1000);
        $this->assertCount(2, $obs['entries']);
    }

    public function testChangedDataGoesToHistory(): void
    {
        $obs = $this->merge($this->empty(), [['g', ['raw' => 1], ['localized' => 'alt']]], 1000);
        $obs = $this->merge($obs, [['g', ['raw' => 1], ['localized' => 'alt']]], 1500);
        $obs = $this->merge($obs, [['g', ['raw' => 1], ['localized' => 'neu']]], 2000);
        $e = array_values($obs['entries'])[0];
        $this->assertSame(['localized' => 'neu'], $e['data']);
        $this->assertSame([['data' => ['localized' => 'alt'], 'last' => 1500]], $e['history']);
        $this->assertSame(3, $e['count']);
    }

    public function testHistoryKeepsLastFive(): void
    {
        $obs = $this->empty();
        for ($i = 0; $i < 8; $i++) {
            $obs = $this->merge($obs, [['g', ['raw' => 1], ['v' => $i]]], 1000 + $i);
        }
        $e = array_values($obs['entries'])[0];
        $this->assertCount(5, $e['history']);
        $this->assertSame(['v' => 2], $e['history'][0]['data']);
        $this->assertSame(['v' => 6], $e['history'][4]['data']);
        $this->assertSame(['v' => 7], $e['data']);
    }

    public function testUpperLimitDropsLeastRecentlySeen(): void
    {
        $obs = $this->merge($this->empty(), [['g', ['raw' => 1], []]], 1000);
        $obs = $this->merge($obs, [['g', ['raw' => 2], []]], 1001);
        $obs = $this->merge($obs, [['g', ['raw' => 1], []]], 1002);
        $obs = $this->merge($obs, [['g', ['raw' => 3], []]], 1003, 2);
        $this->assertCount(2, $obs['entries']);
        $raws = array_map(fn ($e) => $e['key']['raw'], array_values($obs['entries']));
        sort($raws);
        $this->assertSame([1, 3], $raws);
        $this->assertSame(1, $obs['dropped']);
    }

    public function testTextWithoutData(): void
    {
        $this->assertSame('no collected data', $this->call('ObservationsText', [$this->empty()]));
    }

    public function testTextListsGroupsAndHistory(): void
    {
        $obs = $this->merge($this->empty(), [
            ['programType', ['type' => 1, 'raw' => 4], ['localized' => 'Pflege', 'mapped' => '']],
            ['dryingStep', ['type' => 2, 'raw' => 3], ['localized' => 'Normal']],
        ], 1000);
        $obs = $this->merge($obs, [['programType', ['type' => 1, 'raw' => 4], ['localized' => 'Pflegeprogramm', 'mapped' => '']]], 2000);
        $text = $this->call('ObservationsText', [$obs]);
        $this->assertStringContainsString(PHP_EOL . 'dryingStep' . PHP_EOL . '- raw=3, type=2: localized="Normal" (1x, ', $text);
        $this->assertStringContainsString('- raw=4, type=1: localized="Pflegeprogramm", mapped="" (2x, ', $text);
        $this->assertStringContainsString('  previously: localized="Pflege", mapped="" (last ', $text);
        $this->assertLessThan(strpos($text, 'programType'), strpos($text, 'dryingStep'));
    }
}
