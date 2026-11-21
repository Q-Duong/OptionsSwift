<?php

namespace Tests\Unit;

use App\Models\Client;
use App\Services\TerminalToken;
use Tests\TestCase;

/** Token JWT gửi sang server terminal (định dạng đã thống nhất trong docs/terminal-integration.md) */
class TerminalTokenTest extends TestCase
{
    private function decode(string $part): array
    {
        return json_decode(base64_decode(strtr($part, '-_', '+/')), true);
    }

    public function test_token_is_valid_hs256_jwt_with_expected_claims(): void
    {
        $client = new Client(['name' => 'X', 'email' => 'x@example.test']);
        $client->id = 42;

        [$h, $p, $s] = explode('.', TerminalToken::make($client));
        $header = $this->decode($h);
        $payload = $this->decode($p);
        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', "$h.$p", config('services.terminal.secret'), true)), '+/', '-_'), '=');

        $this->assertSame(['alg' => 'HS256', 'typ' => 'JWT'], $header);
        $this->assertSame($expected, $s, 'signature must match the shared secret');
        $this->assertSame('options-terminal', $payload['aud']);
        $this->assertSame('42', $payload['sub']);
        $this->assertEqualsWithDelta(time() + 120, $payload['exp'], 5);
        $this->assertNotEmpty($payload['jti']);
        $this->assertArrayNotHasKey('email', $payload, 'no personal data in the token');
    }

    public function test_iframe_url_points_to_terminal(): void
    {
        $client = new Client();
        $client->id = 1;

        $this->assertStringStartsWith('https://terminal.test/?token=', TerminalToken::iframeUrl($client));
    }

    public function test_short_secret_is_refused(): void
    {
        config(['services.terminal.secret' => 'short']);
        $this->expectException(\RuntimeException::class);

        TerminalToken::make(new Client());
    }
}
