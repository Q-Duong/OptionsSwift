<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Tạo token ký (JWT HS256) cho phép khách mở terminal ở server ngoài (TERMINAL_URL).
 *
 * Luồng: dashboard (đã qua middleware client.approved) -> iframe TERMINAL_URL?token=...
 * Server terminal kiểm tra chữ ký bằng TERMINAL_SHARED_SECRET + hạn exp, rồi tự tạo cookie phiên riêng.
 * Chi tiết phía server terminal: docs/terminal-integration.md
 */
class TerminalToken
{
    public static function make(Client $client): string
    {
        $secret = (string) config('services.terminal.secret');
        if (strlen($secret) < 32) {
            throw new RuntimeException('TERMINAL_SHARED_SECRET chưa cấu hình hoặc quá ngắn (tối thiểu 32 ký tự).');
        }

        $now = time();
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $payload = [
            'iss' => config('app.url'),
            'aud' => 'options-terminal',
            'sub' => (string) $client->getKey(),
            'iat' => $now,
            'exp' => $now + (int) config('services.terminal.token_ttl', 120),
            'jti' => (string) Str::uuid(), // mã dùng 1 lần, server terminal nên chặn dùng lại
        ];

        $segments = [
            self::base64Url(json_encode($header)),
            self::base64Url(json_encode($payload)),
        ];
        $segments[] = self::base64Url(hash_hmac('sha256', implode('.', $segments), $secret, true));

        return implode('.', $segments);
    }

    // URL đầy đủ để nhúng vào iframe ở dashboard
    public static function iframeUrl(Client $client): string
    {
        $base = rtrim((string) config('services.terminal.url'), '/').'/';

        return $base.'?'.http_build_query(['token' => self::make($client)]);
    }

    // Origin của server terminal (scheme://host[:port]) — dùng làm targetOrigin cho postMessage
    public static function origin(): string
    {
        $parts = parse_url((string) config('services.terminal.url'));
        $origin = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '');

        return isset($parts['port']) ? $origin.':'.$parts['port'] : $origin;
    }

    private static function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
