<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

final class MaskSecretsTest extends CommonStubsTestCase
{
    private function mask($str, array $secrets = [], array $fields = []): string
    {
        return $this->call('MaskSecrets', [$str, $secrets, $fields]);
    }

    public static function fieldProvider(): array
    {
        return [
            'json string'       => ['{"access_token": "abc123xyz", "user": "x"}', '{"access_token": "***", "user": "x"}'],
            'json zahl'         => ['{"password": 123456}', '{"password": "***"}'],
            'json apikey'       => ['{"apiKey":"k-1"}', '{"apiKey":"***"}'],
            'json in json'      => ['{"data": "{\"token\": \"geheim\"}"}', '{"data": "{\"token\": \"***\"}"}'],
            'query'             => ['https://x.de/a?appid=4711&q=berlin', 'https://x.de/a?appid=***&q=berlin'],
            'freitext'          => ['login pwd=hallo done', 'login pwd=*** done'],
            'header bearer'     => ["Authorization: Bearer eyJabc.def\r\nAccept: */*", "Authorization: Bearer ***\r\nAccept: */*"],
            'header x-api-key'  => ["X-Api-Key: 12345\n", "X-Api-Key: ***\n"],
            'header cookie'     => ['Set-Cookie: sid=abc; path=/', 'Set-Cookie: ***'],
            'print_r'           => ["Array\n(\n    [client_secret] => s3cr3t\n    [id] => 7\n)\n", "Array\n(\n    [client_secret] => ***\n    [id] => 7\n)\n"],
            'xml'               => ['<auth><password>pw</password></auth>', '<auth><password>***</password></auth>'],
            'unverdächtig'      => ['{"temperature": 21.5, "name": "Bad"}', '{"temperature": 21.5, "name": "Bad"}'],
        ];
    }

    #[DataProvider('fieldProvider')]
    public function testFields(string $in, string $expected): void
    {
        $this->assertSame($expected, $this->mask($in));
    }

    public function testKnownSecrets(): void
    {
        $secret = 'a/b+c d&e';
        $in = 'plain=' . $secret . ' url=' . rawurlencode($secret) . ' form=' . urlencode($secret) . ' json=' . json_encode($secret);
        $out = $this->mask($in, [$secret]);
        $this->assertStringNotContainsString($secret, $out);
        $this->assertStringNotContainsString(rawurlencode($secret), $out);
        $this->assertStringNotContainsString(urlencode($secret), $out);
        $this->assertStringNotContainsString(substr(json_encode($secret), 1, -1), $out);
    }

    public function testShortSecretsIgnored(): void
    {
        // kürzer als 4 Zeichen: nicht ersetzen (würde sonst beliebige Stellen treffen)
        $this->assertSame('value abc here', $this->mask('value abc here', ['abc']));
    }

    public function testSecretInPath(): void
    {
        $this->assertSame('https://api.x.de/v1/***/status', $this->mask('https://api.x.de/v1/TOKEN4711/status', ['TOKEN4711']));
    }

    public function testExtraFields(): void
    {
        $this->assertSame('{"pin": "***", "code": "***"}', $this->mask('{"pin": "1234", "code": "9876"}', [], ['pin', 'code']));
        $this->assertSame('pin=*** other=1', $this->mask('pin=1234 other=1', [], ['pin']));
    }

    public function testArrayInput(): void
    {
        $out = $this->mask(['user' => 'u', 'password' => 'pw123']);
        $this->assertStringContainsString('[password] => ***', $out);
        $this->assertStringContainsString('[user] => u', $out);
    }

    public function testNestedArrayNotMasked(): void
    {
        // print_r: ein Feld mit Array-Inhalt bleibt lesbar, maskiert werden die Felder darin
        $out = $this->mask(['auth' => ['token' => 'abcd', 'expires' => 3600]]);
        $this->assertStringContainsString('[auth] => Array', $out);
        $this->assertStringContainsString('[token] => ***', $out);
        $this->assertStringContainsString('[expires] => 3600', $out);
    }

    public function testEmptyValueKeepsNextLine(): void
    {
        $in = "Array\n(\n    [token] => \n    [expires] => 3600\n)\n";
        $this->assertSame($in, $this->mask($in));
    }

    public function testUnmasked(): void
    {
        $this->host->buffers['UnmaskSecretsUntil'] = (string) (time() + 3600);
        $this->assertSame('{"token": "abc"}', $this->mask('{"token": "abc"}'));
    }

    public function testUnmaskExpired(): void
    {
        $this->host->buffers['UnmaskSecretsUntil'] = (string) (time() - 1);
        $this->assertSame('{"token": "***"}', $this->mask('{"token": "abc"}'));
        $this->assertSame('', $this->host->buffers['UnmaskSecretsUntil']);
    }
}
